<?php

namespace Database\Factories;

use App\Enums\Category;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Par défaut : un téléphone perdu, recherché, avec un IMEI valide.
 * États : lost() / found() / mine(), phone() / computer() / idDocument(), official().
 *
 * @extends Factory<Declaration>
 */
class DeclarationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => DeclarationType::Lost,
            'category' => Category::Phone,
            'status' => DeclarationType::Lost->initialStatus(),
            ...self::device(self::PHONES),
            'identifier' => fake()->numerify('35##############'),
            'description' => fake()->sentence(),
            'city' => fake()->randomElement(config('geska.cities')),
            'location' => fake()->randomElement(['Grand Marché', 'Gare routière', 'Université Joseph Ki-Zerbo', 'Marché de Sankaryaré']),
            'event_date' => fake()->dateTimeBetween('-2 months'),
        ];
    }

    private const PHONES = [['Apple', 'iPhone 13'], ['Tecno', 'Spark 10'], ['Samsung', 'Galaxy A14'], ['Infinix', 'Hot 30']];

    private const COMPUTERS = [['Dell', 'Latitude E7470'], ['HP', 'ProBook 450'], ['Apple', 'MacBook Air'], ['Lenovo', 'ThinkPad T14']];

    /** Marque, modèle et titre composé d'un appareil au hasard */
    private static function device(array $choices): array
    {
        [$brand, $model] = fake()->randomElement($choices);

        return ['brand' => $brand, 'model' => $model, 'title' => "{$brand} {$model}"];
    }

    public function lost(): static
    {
        return $this->ofType(DeclarationType::Lost);
    }

    public function found(): static
    {
        return $this->ofType(DeclarationType::Found);
    }

    /** Fiche "C'est à moi" : photo de preuve obligatoire, pas de lieu ni de date */
    public function mine(): static
    {
        return $this->ofType(DeclarationType::Mine)->state(fn () => [
            'photo_path' => 'declarations/exemple-preuve.svg', // créée par le DatabaseSeeder
            'city' => null,
            'location' => null,
            'event_date' => null,
        ]);
    }

    public function phone(): static
    {
        return $this->state(fn () => [
            'category' => Category::Phone,
            'id_document_type' => null,
            'identifier' => fake()->numerify('35##############'),
        ]);
    }

    public function computer(): static
    {
        return $this->state(fn () => [
            'category' => Category::Computer,
            'id_document_type' => null,
            ...self::device(self::COMPUTERS),
            'identifier' => implode(':', array_map(fn () => strtoupper(fake()->regexify('[0-9A-F]{2}')), range(1, 6))),
        ]);
    }

    /** Pièce d'identité : titre = type de pièce, ni description ni photo */
    public function idDocument(IdDocumentType $documentType = IdDocumentType::Cnib): static
    {
        return $this->state(fn () => [
            'category' => Category::IdDocument,
            'id_document_type' => $documentType,
            'title' => $documentType->label(),
            'brand' => null,
            'model' => null,
            'identifier' => strtoupper(fake()->bothify('?#########')),
            'description' => null,
            'photo_path' => null,
        ]);
    }

    /** Signalement officiel d'une autorité */
    public function official(): static
    {
        return $this->state(fn () => [
            'user_id' => User::factory()->authority(),
            'is_official' => true,
        ]);
    }

    private function ofType(DeclarationType $type): static
    {
        return $this->state(fn () => [
            'type' => $type,
            'status' => $type->initialStatus(),
        ]);
    }
}
