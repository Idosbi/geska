<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;

/**
 * Résultat d'une vérification, avec les textes à afficher selon la situation et
 * celui qui vérifie (docs/regles-et-parcours.md, section 8) :
 * - objet déclaré TROUVÉ : « quelqu'un a déclaré l'avoir trouvé » (c'est peut-être
 *   le propriétaire qui cherche : jamais « non recommandé ») ; si un autre compte l'a
 *   enregistré dans "C'est à moi", avertissement orange et message à ce propriétaire ;
 * - objet déclaré PERDU, ou enregistré par quelqu'un d'autre : « non recommandé » ;
 * - autorité : pas de « non recommandé », mais qui l'a déclaré.
 * Une pièce d'identité n'a pas de notion d'achat : « déclarée perdue / trouvée ».
 */
final class VerificationResult
{
    public function __construct(
        public readonly VerificationOutcome $outcome,
        public readonly Category $category,
        public readonly ?Declaration $declaration = null,
        public readonly ?User $viewer = null,
        /** Objet déclaré trouvé : fiche "C'est à moi" de son propriétaire enregistré, s'il y en a un */
        public readonly ?Declaration $ownerRecord = null,
    ) {
    }

    public function isMatch(): bool
    {
        return $this->declaration !== null;
    }

    /** L'objet de quelqu'un d'autre : on peut laisser un message à son déclarant */
    public function canLeaveMessage(): bool
    {
        return $this->isMatch() && $this->outcome !== VerificationOutcome::Owner && ! $this->viewer?->isAuthority();
    }

    /** Déclaré trouvé par quelqu'un (et non perdu ni enregistré) */
    public function isFound(): bool
    {
        return $this->declaration?->type === DeclarationType::Found;
    }

    /** Déclaré trouvé, alors qu'un propriétaire est enregistré : avertissement orange */
    public function hasRegisteredOwner(): bool
    {
        return $this->ownerRecord !== null;
    }

    /**
     * Déclaration dont on peut contacter l'auteur. Avec un propriétaire enregistré, c'est
     * lui : celui qui dit avoir trouvé l'objet est peut-être celui qui l'a volé.
     */
    public function contactDeclaration(): ?Declaration
    {
        return $this->ownerRecord ?? $this->declaration;
    }

    /** Couleur Tailwind du résultat : red, green, blue, amber ou gray */
    public function color(): string
    {
        return match (true) {
            ! $this->isMatch() => 'gray',
            $this->outcome === VerificationOutcome::Owner => 'blue',
            $this->viewer?->isAuthority() || $this->category === Category::IdDocument || $this->hasRegisteredOwner() => 'amber',
            $this->isFound() => 'green',
            default => 'red',
        };
    }

    public function icon(): string
    {
        return match ($this->color()) {
            'red' => 'triangle-alert',
            'green' => 'hand-helping',
            'blue' => 'user-check',
            'amber' => match (true) {
                $this->category === Category::IdDocument => 'id-card',
                $this->hasRegisteredOwner() => 'triangle-alert',
                default => 'shield-check',
            },
            default => 'search',
        };
    }

    /**
     * Classes Tailwind complètes (jamais construites dynamiquement : Tailwind
     * ne génère que les classes qu'il trouve écrites en entier).
     *
     * @return array{box: string, badge: string, icon: string, title: string}
     */
    public function classes(): array
    {
        return match ($this->color()) {
            'red' => ['box' => 'bg-red-50 border-red-200', 'badge' => 'bg-red-100', 'icon' => 'text-red-600', 'title' => 'text-red-700'],
            'green' => ['box' => 'bg-green-50 border-green-200', 'badge' => 'bg-green-100', 'icon' => 'text-green-600', 'title' => 'text-green-700'],
            'blue' => ['box' => 'bg-blue-50 border-blue-200', 'badge' => 'bg-blue-100', 'icon' => 'text-blue-600', 'title' => 'text-blue-700'],
            'amber' => ['box' => 'bg-amber-50 border-amber-200', 'badge' => 'bg-amber-100', 'icon' => 'text-amber-600', 'title' => 'text-amber-700'],
            default => ['box' => 'bg-gray-50 border-gray-200', 'badge' => 'bg-gray-200', 'icon' => 'text-gray-600', 'title' => 'text-gray-700'],
        };
    }

    public function title(): string
    {
        $isDocument = $this->category === Category::IdDocument;

        if (! $this->isMatch()) {
            return $isDocument ? 'Pièce inconnue' : 'Objet inconnu';
        }
        if ($this->outcome === VerificationOutcome::Owner) {
            return 'Cet objet vous appartient';
        }

        // Autorité : qui l'a déclaré, sans « non recommandé »
        if ($this->viewer?->isAuthority()) {
            return match ($this->declaration->type) {
                DeclarationType::Lost => 'Déclaré perdu par '.$this->declaration->user->name,
                DeclarationType::Found => 'Déclaré trouvé par '.$this->declaration->user->name,
                DeclarationType::Mine => 'Enregistré par '.$this->declaration->user->name,
            };
        }

        return match (true) {
            $isDocument => $this->isFound() ? 'Pièce déclarée trouvée' : 'Pièce déclarée perdue',
            $this->hasRegisteredOwner() => 'Déclaré trouvé, mais un propriétaire est enregistré',
            $this->isFound() => "Quelqu'un a déclaré avoir trouvé cet objet",
            default => 'Objet non recommandé',
        };
    }

    public function message(): string
    {
        if (! $this->isMatch()) {
            return $this->category === Category::IdDocument
                ? 'Aucune déclaration pour ce numéro de pièce.'
                : 'Non enregistré dans notre base de données.';
        }
        if ($this->outcome === VerificationOutcome::Owner) {
            return 'Vous avez déclaré cet appareil comme votre propriété. Aucune action requise.';
        }

        $d = $this->declaration;
        $where = collect([$d->city, $d->event_date ? 'le '.$d->event_date->isoFormat('D MMMM YYYY') : null])->filter()->join(', ');

        return match (true) {
            $d->type === DeclarationType::Mine => 'Cet objet a déjà un propriétaire enregistré dans notre base de données.',
            $this->hasRegisteredOwner() => 'Déclaré trouvé'.($where ? ' à '.$where : '').'. '
                .($this->viewer?->isAuthority()
                    ? 'Cet objet est aussi enregistré comme la propriété de '.$this->ownerRecord->user->name.'.'
                    : "Cet objet appartient à quelqu'un d'autre dans notre base de données : ne l'achetez pas et prévenez son propriétaire."),
            $this->isFound() => 'Déclaré trouvé'.($where ? ' à '.$where : '').". Si c'est le vôtre, laissez un message à la personne qui l'a trouvé.",
            // Signalé par une autorité : le nom du service donne son poids au signalement
            default => 'Déclaré perdu ou volé'.($where ? ' à '.$where : '').'.'
                .($d->is_official ? ' Signalement officiel de '.$d->user->name.'.' : ''),
        };
    }
}
