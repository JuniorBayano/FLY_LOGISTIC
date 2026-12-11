<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Colis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Colis>
 */
class ColisFactory extends Factory
{
    /**
     * Colis aérien de 2 kg reçu en Chine, à payer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'FL-'.fake()->unique()->numerify('99###').'-CMR', // 5 chiffres : jamais un code de la démo
            'client_id' => Client::factory(),
            'description' => 'Téléphones et accessoires',
            'fret' => 'AERIEN',
            'cartons' => 1,
            'quantite' => '2.000',
            'quantite_facturee' => '2.000',
            'tarif_applique' => 8000,
            'montant' => 16000,
            'agence_retrait_id' => Agence::factory(),
            'statut' => 'RECU_CHINE',
            'position' => 'Entrepôt Guangzhou',
            'statut_paiement' => 'A_PAYER',
            'cree_par_admin_id' => Admin::factory(),
        ];
    }

    /** Arrivé à l'agence depuis $jours jours (le stockage court) */
    public function pretDepuis(int $jours): static
    {
        return $this->state(fn (): array => ['statut' => 'PRET_RETRAIT', 'pret_depuis' => now()->subDays($jours)]);
    }
}
