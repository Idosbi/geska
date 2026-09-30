<?php

namespace App\Services;

use App\Enums\Category;
use App\Models\Declaration;

/**
 * Résultat d'une vérification, avec les textes à afficher. Une pièce
 * d'identité n'a pas de notion d'achat "recommandé" : elle est seulement
 * déclarée ou inconnue.
 */
final class VerificationResult
{
    public function __construct(
        public readonly VerificationOutcome $outcome,
        public readonly Category $category,
        public readonly ?Declaration $declaration = null,
    ) {
    }

    public function isMatch(): bool
    {
        return $this->declaration !== null;
    }

    /** Couleur Tailwind du résultat : red, blue, amber ou gray */
    public function color(): string
    {
        if ($this->category === Category::IdDocument) {
            return $this->isMatch() ? 'amber' : 'gray';
        }

        return match ($this->outcome) {
            VerificationOutcome::Flagged, VerificationOutcome::OwnedByOther => 'red',
            VerificationOutcome::Owner => 'blue',
            VerificationOutcome::Unknown => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this->color()) {
            'red' => 'triangle-alert',
            'blue' => 'user-check',
            'amber' => 'id-card',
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
            'blue' => ['box' => 'bg-blue-50 border-blue-200', 'badge' => 'bg-blue-100', 'icon' => 'text-blue-600', 'title' => 'text-blue-700'],
            'amber' => ['box' => 'bg-amber-50 border-amber-200', 'badge' => 'bg-amber-100', 'icon' => 'text-amber-600', 'title' => 'text-amber-700'],
            default => ['box' => 'bg-gray-50 border-gray-200', 'badge' => 'bg-gray-200', 'icon' => 'text-gray-600', 'title' => 'text-gray-700'],
        };
    }

    public function title(): string
    {
        if ($this->category === Category::IdDocument) {
            return $this->isMatch() ? 'Pièce déclarée sur GesKa' : 'Pièce inconnue';
        }

        return match ($this->outcome) {
            VerificationOutcome::Flagged, VerificationOutcome::OwnedByOther => 'Objet non recommandé',
            VerificationOutcome::Owner => 'Cet objet vous appartient',
            VerificationOutcome::Unknown => 'Objet inconnu',
        };
    }

    public function message(): string
    {
        if ($this->category === Category::IdDocument) {
            return $this->isMatch()
                ? "Cette pièce d'identité a été déclarée perdue ou trouvée."
                : 'Aucune déclaration pour ce numéro de pièce.';
        }

        return match ($this->outcome) {
            VerificationOutcome::Flagged => 'Signalé comme perdu ou volé, d\'après notre base de données.',
            VerificationOutcome::OwnedByOther => 'Cet objet a déjà un propriétaire enregistré dans notre base de données.',
            VerificationOutcome::Owner => 'Vous avez déclaré cet appareil comme votre propriété. Aucune action requise.',
            VerificationOutcome::Unknown => 'Non enregistré dans notre base de données.',
        };
    }
}
