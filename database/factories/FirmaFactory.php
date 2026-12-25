<?php

namespace Database\Factories;

use App\Models\Firma;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Firma>
 */
class FirmaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'naziv' => fake()->company(),
            'pib' => fake()->unique()->numerify('#########'),
            'maticni_broj' => fake()->numerify('########'),
            'email' => fake()->companyEmail(),
            'adresa' => fake()->streetAddress(),
        ];
    }

    public function odobrena(): static
    {
        return $this->state(['status' => Firma::ODOBRENA]);
    }

    public function blokirana(): static
    {
        return $this->state(['status' => Firma::BLOKIRANA]);
    }
}
