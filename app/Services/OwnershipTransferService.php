<?php

namespace App\Services;

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\Role;
use App\Enums\TransferStatus;
use App\Models\Declaration;
use App\Models\OwnershipTransfer;
use App\Models\User;
use App\Notifications\OwnershipTransferAnswered;
use App\Notifications\OwnershipTransferOffered;
use App\Support\Phone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cession d'un objet C'est à moi (docs/regles-et-parcours.md, section 5 bis) :
 * - le propriétaire désigne le nouveau détenteur par l'email ou le téléphone de son
 *   compte citoyen ; rien ne change tant que celui-ci n'a pas accepté ;
 * - à l'acceptation, la même fiche passe à son nom avec tout son historique ; la preuve
 *   de possession de l'ancien propriétaire (photo, description) est retirée de la fiche
 *   et gardée pour l'équipe, le nouveau détenteur peut ajouter la sienne ;
 * - jamais pour un objet perdu ou en restitution.
 * Toutes les écritures se font dans une transaction.
 */
final class OwnershipTransferService
{
    /** « J'ai cédé cet objet » : la cession est proposée au compte désigné */
    public function offer(User $owner, Declaration $record, string $recipientLogin): OwnershipTransfer
    {
        $this->ensureTransferable($owner, $record);

        if ($record->openTransfer()) {
            throw ValidationException::withMessages(['recipient' => 'Une cession est déjà en attente pour cet objet : annulez-la avant d\'en proposer une autre.'])->errorBag('transfer');
        }

        $recipient = $this->findRecipient($recipientLogin);
        $error = match (true) {
            ! $recipient => "Aucun compte citoyen GesKa ne correspond à cet email ou à ce numéro. Demandez à l'acquéreur de créer son compte, puis recommencez.",
            $recipient->is($owner) => 'Indiquez le compte du nouveau détenteur, pas le vôtre.',
            $recipient->isSuspended() => "Ce compte ne peut pas recevoir d'objet pour le moment.",
            $this->recipientAlreadyHas($recipient, $record) => 'Ce compte a déjà enregistré un objet avec ce numéro.',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['recipient' => $error])->errorBag('transfer');
        }

        $transfer = new OwnershipTransfer;
        $transfer->forceFill([
            'declaration_id' => $record->id,
            'from_user_id' => $owner->id,
            'from_name' => $owner->name,
            'to_user_id' => $recipient->id,
            'to_name' => $recipient->name,
            'status' => TransferStatus::Pending,
        ])->save();

        $recipient->notify(new OwnershipTransferOffered($transfer));

        return $transfer;
    }

    /** Le propriétaire renonce à la cession avant qu'elle soit acceptée */
    public function cancel(User $owner, OwnershipTransfer $transfer): void
    {
        abort_unless($transfer->from_user_id === $owner->id, 404);
        $this->ensureOpen($transfer);

        $transfer->forceFill(['status' => TransferStatus::Cancelled, 'responded_at' => now()])->save();
    }

    /** Le nouveau détenteur refuse : l'objet reste à son propriétaire, qui est prévenu */
    public function decline(User $recipient, OwnershipTransfer $transfer): void
    {
        abort_unless($transfer->to_user_id === $recipient->id, 404);
        $this->ensureOpen($transfer);

        $transfer->forceFill(['status' => TransferStatus::Declined, 'responded_at' => now()])->save();
        $transfer->fromUser?->notify(new OwnershipTransferAnswered($transfer));
    }

    /**
     * Le nouveau détenteur accepte : la fiche est à lui, avec son historique.
     * Il peut joindre sa propre preuve de possession (photo, description).
     */
    public function accept(User $recipient, OwnershipTransfer $transfer, ?UploadedFile $photo = null, ?string $description = null): Declaration
    {
        abort_unless($transfer->to_user_id === $recipient->id, 404);

        $record = DB::transaction(function () use ($recipient, $transfer, $photo, $description) {
            // Relus verrouillés : la fiche n'a pas changé depuis la proposition
            $transfer = OwnershipTransfer::lockForUpdate()->findOrFail($transfer->id);
            $record = Declaration::lockForUpdate()->find($transfer->declaration_id);
            $this->ensureOpen($transfer);

            $error = match (true) {
                ! $record || $record->user_id !== $transfer->from_user_id || $record->type !== DeclarationType::Mine
                    => "Cet objet n'est plus disponible pour une cession.",
                $record->status !== DeclarationStatus::Owned
                    => "Cet objet a été déclaré perdu entre-temps : la cession n'est plus possible.",
                $this->recipientAlreadyHas($recipient, $record)
                    => 'Vous avez déjà enregistré un objet avec ce numéro.',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['transfer' => $error])->errorBag('acceptTransfer');
            }

            // La preuve de l'ancien propriétaire (facture à son nom...) ne passe pas au nouveau
            $transfer->forceFill([
                'status' => TransferStatus::Accepted,
                'responded_at' => now(),
                'previous_photo_path' => $record->photo_path,
                'previous_description' => $record->description,
            ])->save();

            $record->user()->associate($recipient);
            $record->forceFill([
                'photo_path' => $photo?->store('declarations', 'public'),
                'description' => filled($description) ? trim($description) : null,
            ])->save();
            $record->recordEvent(DeclarationEventType::OwnershipTransferred, $recipient, [
                'from_user_id' => $transfer->from_user_id,
                'from_name' => $transfer->from_name,
                'to_user_id' => $recipient->id,
                'to_name' => $transfer->to_name,
            ]);

            return $record;
        });

        $transfer->refresh()->fromUser?->notify(new OwnershipTransferAnswered($transfer));

        return $record;
    }

    /** Fiche C'est à moi du citoyen, objet en main (ni perdu ni en restitution) */
    private function ensureTransferable(User $owner, Declaration $record): void
    {
        // La fiche d'un autre compte répond « introuvable » (section 16)
        abort_unless($record->user_id === $owner->id && $record->type === DeclarationType::Mine, 404);

        if (! $owner->isCitizen() || $record->status !== DeclarationStatus::Owned) {
            throw ValidationException::withMessages(['recipient' => "Seul un objet en votre possession peut être cédé : pas un objet déclaré perdu."])->errorBag('transfer');
        }
    }

    /** @throws ValidationException la cession a déjà reçu une réponse ou a expiré */
    private function ensureOpen(OwnershipTransfer $transfer): void
    {
        if (! $transfer->isOpen()) {
            throw ValidationException::withMessages(['transfer' => $transfer->isExpired()
                ? 'Cette cession a expiré : le propriétaire peut vous la proposer à nouveau.'
                : "Cette cession n'est plus en attente."])->errorBag('acceptTransfer');
        }
    }

    /** Compte citoyen désigné par son email ou son numéro de téléphone */
    private function findRecipient(string $login): ?User
    {
        $login = trim($login);
        $query = User::where('role', Role::Citizen);

        return str_contains($login, '@')
            ? $query->where('email', Str::lower($login))->first()
            : (($phone = Phone::normalize($login)) ? $query->where('phone', $phone)->first() : null);
    }

    /** Un objet n'a qu'un propriétaire : pas deux fiches au même numéro pour un compte */
    private function recipientAlreadyHas(User $recipient, Declaration $record): bool
    {
        return $recipient->declarations()->ofType(DeclarationType::Mine)
            ->where('category', $record->category)
            ->where('identifier', $record->identifier)
            ->exists();
    }
}
