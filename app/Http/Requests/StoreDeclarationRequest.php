<?php

namespace App\Http\Requests;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Support\Identifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Nouvelle déclaration (docs/regles-et-parcours.md, sections 3 et 4). Les
 * champs attendus dépendent du type et de la catégorie :
 * - le numéro (IMEI, adresse MAC, numéro de la pièce) est obligatoire pour tout le monde ;
 * - pièce d'identité : type de pièce + numéro, ni nom, ni description, ni photo ;
 * - "C'est à moi" : photo de preuve obligatoire, ni date ni lieu ;
 * - perdu / trouvé : date (jamais future), ville et lieu obligatoires.
 * Les coordonnées ne sont jamais demandées : elles viennent du compte.
 */
class StoreDeclarationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // accès déjà limité par le middleware role:citizen
    }

    /** Numéros normalisés avant validation (espaces, tirets, casse) */
    protected function prepareForValidation(): void
    {
        $category = Category::tryFrom((string) $this->input('category'));
        if ($category && $this->filled('identifier')) {
            $this->merge(['identifier' => Identifier::normalize($category, $this->input('identifier'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = DeclarationType::tryFrom((string) $this->input('type'));
        $category = Category::tryFrom((string) $this->input('category'));
        $isIdDocument = $category === Category::IdDocument;
        $isMine = $type === DeclarationType::Mine;
        $fromMine = $this->filled('from_mine_id');

        return [
            // Une autorité ne déclare jamais "C'est à moi" (section 4)
            'type' => ['required', $this->user()->isAuthority()
                ? Rule::enum(DeclarationType::class)->except([DeclarationType::Mine])
                : Rule::enum(DeclarationType::class)],
            'category' => ['required', Rule::enum(Category::class)],
            'from_mine_id' => ['nullable', 'integer'],
            'from_lost_id' => ['nullable', 'integer'],

            'id_document_type' => $isIdDocument ? ['required', Rule::enum(IdDocumentType::class)] : ['prohibited'],
            // Téléphone / ordinateur : marque obligatoire, modèle facultatif pour un objet trouvé
            // (celui qui le trouve ne connaît pas toujours le modèle exact)
            'brand' => $isIdDocument ? ['prohibited'] : ['required', 'string', 'max:60'],
            'model' => $isIdDocument ? ['prohibited'] : [$type === DeclarationType::Found ? 'nullable' : 'required', 'string', 'max:100'],
            'description' => $isIdDocument ? ['prohibited'] : [$isMine ? 'nullable' : 'required', 'string', 'max:2000'],
            // Toujours obligatoire : tout GesKa repose sur le numéro (vérification, rapprochement,
            // restitution). Perte depuis une fiche : le numéro est repris de la fiche
            'identifier' => [$fromMine ? 'nullable' : 'required', 'string', 'max:64'],
            'photo' => $isIdDocument
                ? ['prohibited']
                : [$isMine ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],

            'event_date' => $isMine ? ['prohibited'] : ['required', 'date', 'before_or_equal:today'],
            'city' => $isMine ? ['prohibited'] : ['required', Rule::in(config('geska.cities'))],
            'location' => $isMine ? ['prohibited'] : ['required', 'string', 'max:190'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => match (Category::tryFrom((string) $this->input('category'))) {
                Category::Phone => "L'IMEI est obligatoire : sans lui, l'objet ne peut être ni vérifié ni rapproché.",
                Category::Computer => "L'adresse MAC est obligatoire : sans elle, l'objet ne peut être ni vérifié ni rapproché.",
                default => 'Le numéro est obligatoire.',
            },
        ];
    }

    /**
     * Règles qui croisent plusieurs champs : catégorie permise pour ce type,
     * format du numéro, fiche d'origine, une seule perte en cours par objet.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $type = DeclarationType::from($this->input('type'));
            $category = Category::from($this->input('category'));

            if (! $category->allowsType($type)) {
                $validator->errors()->add('category', "Une pièce d'identité ne peut être déclarée que perdue ou trouvée.");

                return;
            }

            if ($this->filled('from_lost_id') && ! $this->fromLost()) {
                $validator->errors()->add('from_lost_id', "Cette perte ne peut plus être enregistrée dans « C'est à moi ».");

                return;
            }

            if ($this->filled('from_mine_id') && ! $this->fromMine()) {
                $validator->errors()->add('from_mine_id', "Cet objet n'est plus disponible dans « C'est à moi ».");

                return;
            }

            // Depuis une fiche, catégorie et numéro font foi (ceux de la fiche)
            $category = $this->fromMine()?->category ?? $category;
            $identifier = $this->fromMine()?->identifier ?? $this->input('identifier');
            if ($identifier && ! $this->fromMine()) {
                $documentType = IdDocumentType::tryFrom((string) $this->input('id_document_type'));
                if ($error = Identifier::error($category, $identifier, $documentType)) {
                    $validator->errors()->add('identifier', $error);

                    return;
                }
            }

            if ($identifier && ! $this->fromMine() && ($error = $this->conflictError($type, $category, $identifier))) {
                $validator->errors()->add('identifier', $error);

                return;
            }

            if ($type === DeclarationType::Lost && $identifier && $this->hasActiveLoss($category, $identifier)) {
                $validator->errors()->add('identifier', 'Vous avez déjà une déclaration de perte en cours pour cet objet.');
            }
        }];
    }

    /** Fiche "C'est à moi" d'origine : au citoyen, active, et seulement pour une perte */
    public function fromMine(): ?Declaration
    {
        if (! $this->filled('from_mine_id') || $this->input('type') !== DeclarationType::Lost->value) {
            return null;
        }

        return once(fn () => $this->user()->declarations()
            ->ofType(DeclarationType::Mine)
            ->where('status', DeclarationStatus::Owned)
            ->find($this->integer('from_mine_id')));
    }

    /**
     * Perte d'origine d'une fiche "C'est à moi" (objet retrouvé ou restitué) :
     * au citoyen, close, sans fiche, jamais une pièce d'identité.
     */
    public function fromLost(): ?Declaration
    {
        if (! $this->filled('from_lost_id') || $this->input('type') !== DeclarationType::Mine->value) {
            return null;
        }

        return once(fn () => $this->user()->declarations()
            ->ofType(DeclarationType::Lost)
            ->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::Returned])
            ->where('category', '!=', Category::IdDocument)
            ->whereNull('mine_declaration_id')
            ->find($this->integer('from_lost_id')));
    }

    /**
     * Numéro déjà revendiqué par un autre compte (section 8). GesKa ne juge pas qui
     * dit vrai : il refuse, invite à vérifier le numéro ou à écrire à l'autre personne,
     * et oriente vers la police ou la gendarmerie. Le formulaire fait la même
     * vérification dès la saisie (DeclareController::checkNumber).
     * - C'est à moi : jamais sur un numéro déclaré perdu, ni déjà enregistré, par un autre ;
     * - perte : jamais sur un numéro enregistré par un autre — sauf par une autorité,
     *   dont le signalement officiel retire la fiche (CreateDeclaration).
     */
    private function conflictError(DeclarationType $type, Category $category, string $identifier): ?string
    {
        $user = $this->user();

        return match (true) {
            $type === DeclarationType::Mine && Declaration::lossOfAnother($category, $identifier, $user) !== null
                => "Ce numéro est déclaré perdu ou volé par un autre utilisateur : vous ne pouvez pas l'enregistrer comme le vôtre. Si vous l'avez en main, prévenez son propriétaire depuis « Vérifier un objet ».",
            $type === DeclarationType::Mine && Declaration::registeredByAnother($category, $identifier, $user)
                => "Ce numéro est déjà enregistré comme la propriété d'un autre utilisateur. Vérifiez votre numéro. Si vous avez acheté cet appareil, demandez au vendeur de vous le céder depuis GesKa (« J'ai cédé cet objet » sur sa fiche) ; sinon, adressez-vous à la police ou à la gendarmerie avec votre preuve d'achat.",
            $type === DeclarationType::Lost && ! $user->isAuthority() && Declaration::registeredByAnother($category, $identifier, $user)
                => "Ce numéro est déjà enregistré comme la propriété d'un autre utilisateur. Vérifiez votre numéro ou écrivez-lui ; si cet appareil est bien le vôtre, adressez-vous à la police ou à la gendarmerie avec votre preuve d'achat.",
            default => null,
        };
    }

    private function hasActiveLoss(Category $category, string $identifier): bool
    {
        return $this->user()->declarations()->activeLoss()
            ->where('category', $category)
            ->where('identifier', $identifier)
            ->exists();
    }
}
