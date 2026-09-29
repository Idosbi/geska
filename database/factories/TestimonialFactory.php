<?php

namespace Database\Factories;

use App\Enums\TestimonialStatus;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(4, 5),
            'message' => fake()->randomElement([
                "J'ai retrouvé mon téléphone en deux jours grâce à GesKa. Merci !",
                "Avant d'acheter un téléphone d'occasion, je vérifie toujours son IMEI ici.",
                'Ma CNIB avait été déposée au commissariat, GesKa m\'a prévenu tout de suite.',
            ]),
            'status' => TestimonialStatus::Published,
        ];
    }
}
