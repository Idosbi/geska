<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Par défaut : un citoyen. États authority() et admin() pour les autres rôles.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => Role::Citizen,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'city' => fake()->randomElement(config('geska.cities')),
            // Numéro burkinabè : +226 suivi de 8 chiffres
            'phone' => '+226'.fake()->unique()->numerify('7#######'),
            'phone_is_whatsapp' => fake()->boolean(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /** Compte autorité (police, gendarmerie) — pas de nom/prénom ni de téléphone de connexion */
    public function authority(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Authority,
            'first_name' => null,
            'last_name' => null,
            'phone' => null,
            'phone_is_whatsapp' => false,
            'authority_name' => 'Police Nationale — '.$attributes['city'],
            'authority_code' => 'police-'.Str::slug($attributes['city']).'-'.Str::random(4),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Admin,
            'first_name' => null,
            'last_name' => null,
            'phone' => null,
            'phone_is_whatsapp' => false,
        ]);
    }
}
