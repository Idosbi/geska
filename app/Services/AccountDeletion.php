<?php

namespace App\Services;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\User;
use App\Notifications\AccountDeleted;
use App\Notifications\AccountDeletionRefused;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Demande de suppression de compte (docs/regles-et-parcours.md, sections 11 et 14) :
 * le citoyen demande, l'admin valide ou refuse (mini-admin). Demande — et
 * validation — impossibles tant que :
 * - une restitution est en cours ;
 * - le citoyen a déclaré un objet trouvé qui n'a pas encore été restitué.
 */
final class AccountDeletion
{
    /**
     * Raisons qui empêchent la demande (vide = demande possible).
     *
     * @return list<string>
     */
    public function blockers(User $user): array
    {
        $blockers = [];

        if ($user->declarations()->where('status', DeclarationStatus::InProgress)->exists()) {
            $blockers[] = 'Une restitution est en cours : terminez-la avec l\'autre partie avant de supprimer votre compte.';
        }

        $unreturnedFound = $user->declarations()
            ->ofType(DeclarationType::Found)
            ->where('status', DeclarationStatus::Found)
            ->count();
        if ($unreturnedFound) {
            $blockers[] = $unreturnedFound > 1
                ? "Vous avez déclaré {$unreturnedFound} objets trouvés qui n'ont pas encore été restitués à leur propriétaire."
                : "Vous avez déclaré un objet trouvé qui n'a pas encore été restitué à son propriétaire.";
        }

        return $blockers;
    }

    public function request(User $user): void
    {
        $user->forceFill(['deletion_requested_at' => now()])->save();
    }

    public function cancel(User $user): void
    {
        $user->forceFill(['deletion_requested_at' => null])->save();
    }

    /**
     * Validation par l'admin : le compte et ses déclarations sont supprimés.
     * Les déclarations sont supprimées une par une pour que leurs photos soient
     * effacées du disque (événement "deleted" de Declaration).
     *
     * @throws ValidationException la situation a changé depuis la demande
     */
    public function approve(User $user): void
    {
        if (! $user->deletion_requested_at) {
            throw ValidationException::withMessages(['status' => "Ce compte n'a pas demandé sa suppression."]);
        }
        if ($blockers = $this->blockers($user)) {
            throw ValidationException::withMessages(['status' => $blockers[0]]);
        }

        [$email, $name] = [$user->email, $user->name];

        DB::transaction(function () use ($user) {
            $user->declarations()->withTrashed()->get()->each->forceDelete(); // corbeille comprise
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->delete();
        });

        Notification::route('mail', $email)->notify(new AccountDeleted($name));
    }

    /** Refus par l'admin, avec un motif transmis au citoyen */
    public function refuse(User $user, string $reason): void
    {
        $this->cancel($user);
        $user->notify(new AccountDeletionRefused($reason));
    }
}
