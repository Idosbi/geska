<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use App\Notifications\RestitutionCompleted;
use App\Notifications\RestitutionModerated;
use App\Notifications\RestitutionReminder;
use App\Notifications\RestitutionStarted;
use App\Support\Space;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Correspondances et restitution (docs/regles-et-parcours.md, sections 6 et 7) :
 * - le propriétaire d'une perte écarte une correspondance, ou lance la restitution
 *   (les coordonnées sont alors échangées pour organiser la remise) ;
 * - la déclaration du propriétaire fait foi : dès qu'il confirme avoir récupéré
 *   son objet, la restitution est terminée. Celui qui l'a trouvé ne confirme rien.
 * Toutes les écritures se font dans une transaction.
 */
final class RestitutionService
{
    public function __construct(
        private readonly MatchFinder $matchFinder,
        private readonly LossRecovery $lossRecovery,
    ) {
    }

    /** "Ce n'est pas mon objet" : la correspondance ne sera plus proposée */
    public function dismiss(User $user, Declaration $lost, Declaration $found): void
    {
        $this->ensureValidMatch($user, $lost, $found);

        $lost->dismissedMatches()->syncWithoutDetaching([$found->id]);
    }

    /** "C'est mon objet" : lance la restitution, les deux déclarations passent "en cours" */
    public function initiate(User $user, Declaration $lost, Declaration $found): Restitution
    {
        $restitution = DB::transaction(function () use ($user, $lost, $found) {
            // Relus verrouillés : deux clics simultanés ne créent pas deux restitutions
            $lost = Declaration::lockForUpdate()->findOrFail($lost->id);
            $found = Declaration::lockForUpdate()->findOrFail($found->id);
            $this->ensureValidMatch($user, $lost, $found);

            $restitution = new Restitution;
            $restitution->forceFill([
                'lost_declaration_id' => $lost->id,
                'found_declaration_id' => $found->id,
                'initiated_by' => $user->id,
                'status' => RestitutionStatus::Pending,
            ])->save();

            $lost->forceFill(['status' => DeclarationStatus::InProgress])->save();
            $found->forceFill(['status' => DeclarationStatus::InProgress])->save();
            $lost->recordEvent(DeclarationEventType::RestitutionStarted, $user);
            $found->recordEvent(DeclarationEventType::RestitutionStarted, $user);

            return $restitution;
        });

        $found->user->notify(new RestitutionStarted($restitution));

        return $restitution;
    }

    /**
     * « J'ai récupéré mon objet » : seul le propriétaire de la perte confirme, et sa
     * confirmation termine la restitution — déclarations "restituées", fiche C'est à
     * moi réactivée, les deux parties prévenues. La personne qui a trouvé l'objet
     * n'a rien à confirmer.
     */
    public function confirm(User $user, Restitution $restitution, ?string $message = null): Restitution
    {
        $completedNow = false;

        $restitution = DB::transaction(function () use ($user, $restitution, &$completedNow) {
            $restitution = Restitution::lockForUpdate()->findOrFail($restitution->id);
            $lost = $restitution->lostDeclaration;
            $found = $restitution->foundDeclaration;

            // Un tiers ne doit pas apprendre que cette restitution existe : introuvable
            abort_unless(in_array($user->id, [$lost->user_id, $found->user_id], true), 404);
            if ($user->id !== $lost->user_id) {
                throw ValidationException::withMessages(['restitution' => "C'est le propriétaire de l'objet qui confirme l'avoir récupéré."]);
            }

            if ($restitution->isCompleted()) {
                return $restitution; // déjà terminée : rien à faire
            }

            $restitution->forceFill(['lost_confirmed_at' => now()]);
            $lost->recordEvent(DeclarationEventType::RestitutionConfirmed, $user);
            $this->complete($restitution, $lost, $found);
            $restitution->save();
            $completedNow = true;

            return $restitution;
        });

        if ($completedNow) {
            $this->notifyCompleted($restitution, $message);
        }

        return $restitution;
    }

    /**
     * « Je l'ai retrouvé », rendu par la personne qui l'avait trouvé : la perte et
     * l'objet trouvé passent directement à "restitué", sans étape intermédiaire
     * (le propriétaire a déjà son objet, sa déclaration suffit).
     */
    public function recover(User $user, Declaration $lost, Declaration $found, ?string $message = null): Restitution
    {
        $restitution = DB::transaction(function () use ($user, $lost, $found) {
            $lost = Declaration::lockForUpdate()->findOrFail($lost->id);
            $found = Declaration::lockForUpdate()->findOrFail($found->id);
            $this->ensureValidMatch($user, $lost, $found);

            $restitution = new Restitution;
            $restitution->forceFill([
                'lost_declaration_id' => $lost->id,
                'found_declaration_id' => $found->id,
                'initiated_by' => $user->id,
                'lost_confirmed_at' => now(),
            ]);
            $lost->recordEvent(DeclarationEventType::RestitutionConfirmed, $user);
            $this->complete($restitution, $lost, $found);
            $restitution->save();

            return $restitution;
        });

        $this->notifyCompleted($restitution, $message);

        return $restitution;
    }

    /**
     * Les deux parties sont prévenues ; chacune avec le lien de son côté. Le mot
     * (facultatif) laissé par le propriétaire à la personne qui avait trouvé son
     * objet arrive dans ses Messages, comme un « Contacter », et dans sa notification.
     */
    private function notifyCompleted(Restitution $restitution, ?string $message = null): void
    {
        $lost = $restitution->lostDeclaration->fresh();
        $found = $restitution->foundDeclaration;
        $message = trim((string) $message) ?: null;
        $note = null;

        if ($message) {
            $note = new ContactMessage([
                'sender_name' => $lost->user->name,
                'sender_email' => $lost->user->email,
                'message' => $message,
            ]);
            $note->declaration()->associate($found);
            $note->sender()->associate($lost->user);
            $note->save();
        }

        $lost->user->notify(new RestitutionCompleted($lost->title, $this->ownerLink($lost)));
        $found->user->notify(new RestitutionCompleted(
            $found->title,
            // Avec un mot du propriétaire : la notification ouvre la conversation, où l'on peut lui répondre
            $note ? Space::route('inbox', ['ouvrir' => 'm-'.$note->id], false, $found->user) : Space::route('returned', [], false, $found->user),
            byOwner: true,
            ownerMessage: $message,
        ));
    }

    /**
     * Rappels aux propriétaires qui n'ont pas confirmé avoir récupéré leur objet
     * (commande planifiée geska:remind-restitutions). Un rappel par palier de
     * `geska.restitution_reminder_days` franchi ; un seul à la fois, même si
     * plusieurs paliers sont passés d'un coup.
     *
     * @return int nombre de rappels envoyés
     */
    public function remindOwners(): int
    {
        $days = config('geska.restitution_reminder_days');
        $sent = 0;

        Restitution::where('status', RestitutionStatus::Pending)
            ->with('lostDeclaration.user')
            ->get()
            ->each(function (Restitution $restitution) use ($days, &$sent) {
                $lost = $restitution->lostDeclaration;
                $passed = count(array_filter($days, fn (int $day) => $restitution->ageInDays() >= $day));

                if ($passed <= $restitution->reminders_sent || ! $lost || $lost->trashed() || $lost->user->isSuspended()) {
                    return;
                }

                $lost->user->notify(new RestitutionReminder($restitution));
                $restitution->forceFill(['reminders_sent' => $passed])->save();
                $sent++;
            });

        return $sent;
    }

    /**
     * Admin : restitution bloquée clôturée à la place du propriétaire qui ne revient
     * pas confirmer. Même fin qu'après sa confirmation ; motif inscrit et transmis
     * aux deux parties.
     */
    public function forceComplete(User $admin, Restitution $restitution, string $reason): Restitution
    {
        $restitution = DB::transaction(function () use ($admin, $restitution, $reason) {
            $restitution = $this->lockPending($restitution);
            $lost = $restitution->lostDeclaration;
            $found = $restitution->foundDeclaration;

            $lost->recordEvent(DeclarationEventType::RestitutionClosedByAdmin, $admin, ['reason' => $reason]);
            $found->recordEvent(DeclarationEventType::RestitutionClosedByAdmin, $admin, ['reason' => $reason]);
            $this->complete($restitution, $lost, $found);
            $restitution->save();

            return $restitution;
        });

        $lost = $restitution->lostDeclaration->fresh();
        $found = $restitution->foundDeclaration;
        $lost->user->notify(new RestitutionModerated('closed', $lost->title, $this->ownerLink($lost), $reason));
        $found->user->notify(new RestitutionModerated('closed', $found->title, Space::route('returned', [], false, $found->user), $reason));

        return $restitution;
    }

    /**
     * Admin : restitution bloquée annulée. La perte repart en recherche, l'objet
     * trouvé redevient disponible ; la restitution est retirée (l'historique des
     * deux objets garde la trace et le motif).
     */
    public function cancel(User $admin, Restitution $restitution, string $reason): void
    {
        [$lost, $found] = DB::transaction(function () use ($admin, $restitution, $reason) {
            $restitution = $this->lockPending($restitution);
            $lost = $restitution->lostDeclaration;
            $found = $restitution->foundDeclaration;

            $lost->forceFill(['status' => DeclarationStatus::Searching])->save();
            $found->forceFill(['status' => DeclarationStatus::Found])->save();
            $lost->recordEvent(DeclarationEventType::RestitutionCancelled, $admin, ['reason' => $reason]);
            $found->recordEvent(DeclarationEventType::RestitutionCancelled, $admin, ['reason' => $reason]);
            $restitution->delete();

            return [$lost, $found];
        });

        foreach ([$lost, $found] as $declaration) {
            $declaration->user->notify(new RestitutionModerated('cancelled', $declaration->title,
                Space::route('declarations.show', $declaration, false, $declaration->user), $reason));
        }
    }

    /**
     * Fin d'une restitution : déclarations "restituées", l'objet revient dans
     * C'est à moi (fiche réactivée, ou créée si la perte a déjà une photo et un
     * numéro ; jamais pour une pièce d'identité ni pour une autorité).
     */
    private function complete(Restitution $restitution, Declaration $lost, Declaration $found): void
    {
        $restitution->status = RestitutionStatus::Completed;
        $lost->forceFill(['status' => DeclarationStatus::Returned])->save();
        $found->forceFill(['status' => DeclarationStatus::Returned])->save();
        // L'historique nomme l'autre partie : « rendu par ... » côté perte, « rendu à ... » côté objet trouvé
        $lost->recordEvent(DeclarationEventType::RestitutionCompleted, data: ['with' => $found->user->name]);
        $found->recordEvent(DeclarationEventType::RestitutionCompleted, data: ['with' => $lost->user->name]);

        if ($lost->mineDeclaration) {
            $lost->mineDeclaration->forceFill(['status' => DeclarationStatus::Owned])->save();
        } elseif ($lost->user->isCitizen() && $lost->category !== Category::IdDocument && $lost->identifier && $lost->photo_path
            && ! Declaration::registeredByAnother($lost->category, $lost->identifier, $lost->user)) { // jamais deux fiches pour un numéro
            $record = $this->lossRecovery->createRecordFromLoss($lost, $lost->identifier);
            $record->recordEvent(DeclarationEventType::RegisteredAsMine, $lost->user);
        }
    }

    /**
     * Lien du propriétaire après la restitution : sa fiche C'est à moi ; sinon le
     * formulaire pré-rempli pour l'y enregistrer ; pièce d'identité ou autorité :
     * la page de la perte.
     */
    private function ownerLink(Declaration $lost): string
    {
        return match (true) {
            (bool) $lost->mine_declaration_id => Space::route('mine', [], false, $lost->user),
            $lost->category === Category::IdDocument || ! $lost->user->isCitizen() => Space::route('declarations.show', $lost, false, $lost->user),
            default => Space::route('declare', ['type' => 'mine', 'from_lost' => $lost->id], false, $lost->user),
        };
    }

    /** @throws ValidationException la restitution n'est plus en attente */
    private function lockPending(Restitution $restitution): Restitution
    {
        $restitution = Restitution::lockForUpdate()->findOrFail($restitution->id);
        if ($restitution->status !== RestitutionStatus::Pending) {
            throw ValidationException::withMessages(['restitution' => "Cette restitution n'est plus en attente."]);
        }

        return $restitution;
    }

    /**
     * La perte est bien au citoyen et encore recherchée, l'objet trouvé encore
     * disponible, et c'est une correspondance valide (même catégorie, numéro...).
     *
     * La perte d'un autre compte, ou une déclaration qui n'est pas un objet trouvé,
     * répond « introuvable » (404) : on ne confirme pas son existence.
     *
     * @throws ValidationException
     */
    private function ensureValidMatch(User $user, Declaration $lost, Declaration $found): void
    {
        abort_unless($lost->user_id === $user->id && $lost->type === DeclarationType::Lost, 404);
        abort_unless($found->type === DeclarationType::Found, 404);

        $error = match (true) {
            $lost->status !== DeclarationStatus::Searching => "Cette déclaration n'est plus en recherche.",
            // Même réponse qu'un objet déjà réclamé : rien n'est dit d'un objet qui ne correspond pas
            $found->status !== DeclarationStatus::Found,
            ! $this->matchFinder->find($lost)->contains('id', $found->id) => "Cet objet n'est plus disponible pour une restitution.",
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['restitution' => $error]);
        }
    }
}
