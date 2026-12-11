<?php

namespace Database\Factories;

use App\Models\Agence;
use App\Models\Annonce;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Annonce>
 */
class AnnonceFactory extends Factory
{
    /**
     * Annonce en attente de réception en Chine.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'AN-'.fake()->unique()->numerify('9###'),
            'client_id' => Client::factory(),
            'description' => 'Chaussures de sport',
            'fret' => 'AERIEN',
            'cartons' => 2,
            'fournisseur' => 'Guangzhou Sport Co.',
            'suivi_fournisseur' => fake()->unique()->bothify('SF#########'),
            'agence_retrait_id' => Agence::factory(),
            'statut' => 'EN_ATTENTE',
        ];
    }
}
