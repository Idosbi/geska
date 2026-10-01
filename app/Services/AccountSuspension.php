<?php

namespace App\Services;

use App\Enums\DeclarationStatus;
use App\Models\User;
use App\Notifications\AccountReactivated;
use App\Notifications\AccountSuspended;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Suspension d'un compte citoyen par l'admin (docs/regles-et-parcours.md,
 * section 14) : plus de connexion, déclarations retirées de Parcourir et des
 * rapprochements (la vérification d'un numéro, elle, continue de signaler ses
 * objets perdus). Réversible : la réactivation rend tout visible.
 */
final class AccountSuspension
{
    /** @throws ValidationException */
    public function suspend(User $user, string $reason): void
    {
        $error = match (true) {
            // Citoyen ou autorité (compte de service compromis) ; jamais un administrateur
            $user->isAdmin() => 'Un compte administrateur ne peut pas être suspendu.',
            $user->isSuspended() => 'Ce compte est déjà suspendu.',
            // L'autre partie resterait bloquée : l'admin règle d'abord la restitution
            $user->declarations()->where('status', DeclarationStatus::InProgress)->exists() => 'Une restitution est en cours : annulez-la ou clôturez-la avant de suspendre ce compte.',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['status' => $error]);
        }

        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();

        // Il ne peut plus se connecter : prévenu par email uniquement
        Notification::route('mail', $user->email)->notify(new AccountSuspended($user->name, $reason));
    }

    public function reactivate(User $user): void
    {
        if (! $user->isSuspended()) {
            throw ValidationException::withMessages(['status' => "Ce compte n'est pas suspendu."]);
        }

        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        $user->notify(new AccountReactivated);
    }
}
