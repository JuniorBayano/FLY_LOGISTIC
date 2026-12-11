<?php

namespace Database\Factories;

use App\Models\Colis;
use App\Models\Litige;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Litige>
 */
class LitigeFactory extends Factory
{
    /**
     * Litige ouvert par le client, pour un de ses colis.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'LT-'.fake()->unique()->numerify('9###'),
            'colis_id' => Colis::factory(),
            'client_id' => fn (array $attributs): int => Colis::findOrFail($attributs['colis_id'])->client_id,
            'type' => 'RETARD',
            'description' => 'Mon colis a mis 12 jours au lieu de 7.',
            'source' => 'CLIENT',
            'statut' => 'OUVERT',
            'ouvert_le' => now(),
        ];
    }
}
