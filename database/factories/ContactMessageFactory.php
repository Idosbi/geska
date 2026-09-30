<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use App\Models\Declaration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Message "Contacter" reçu au sujet d'une déclaration (non lu par défaut).
 *
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'declaration_id' => Declaration::factory(),
            'sender_name' => fake()->name(),
            'sender_email' => fake()->safeEmail(),
            'message' => fake()->randomElement([
                "Bonjour, je crois avoir vu votre téléphone au marché hier. Est-ce qu'il a une coque rouge ?",
                "J'ai trouvé un objet qui ressemble au vôtre, pouvez-vous me donner un détail pour vérifier ?",
            ]),
        ];
    }

    public function read(): static
    {
        return $this->state(fn () => ['read_at' => now()]);
    }
}
