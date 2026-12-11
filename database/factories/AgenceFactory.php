<?php

namespace Database\Factories;

use App\Models\Agence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agence>
 */
class AgenceFactory extends Factory
{
    /**
     * Agence de retrait au Cameroun.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => 'Douala · '.fake()->unique()->lastName(),
            'pays' => 'CAMEROUN',
            'adresse' => fake()->streetAddress().', Douala',
            'horaires' => 'Lun–Sam · 08h00–18h30',
            'whatsapp' => '237690000000',
            'actif' => true,
        ];
    }

    public function chine(): static
    {
        return $this->state(fn (): array => [
            'nom' => 'Chine · '.fake()->unique()->city(),
            'pays' => 'CHINE',
            'horaires' => null,
            'whatsapp' => null,
        ]);
    }
}
