<?php

namespace Database\Factories;

use App\Models\Colis;
use App\Models\Fichier;
use App\Models\PreuvePaiement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreuvePaiement>
 */
class PreuvePaiementFactory extends Factory
{
    /**
     * Preuve Orange Money en attente, pour le fret d'un colis (le colis doit appartenir au client).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PP-'.fake()->unique()->numerify('9###'),
            'colis_id' => Colis::factory()->state(['statut_paiement' => 'PREUVE_ENVOYEE']),
            'client_id' => fn (array $attributs): int => Colis::findOrFail($attributs['colis_id'])->client_id,
            'objet' => 'FRET',
            'operateur' => 'ORANGE_MONEY',
            'reference' => fake()->unique()->bothify('PP######.####.?####'),
            'numero_payeur' => '699412188',
            'montant_attendu' => fn (array $attributs): int => Colis::findOrFail($attributs['colis_id'])->montant,
            'fichier_id' => fn (): int => Fichier::create([
                'chemin' => 'preuves/'.fake()->uuid().'.jpg',
                'nom_origine' => 'capture.jpg',
                'type_mime' => 'image/jpeg',
                'taille' => 120_000,
                'depose_le' => now(),
            ])->id,
            'statut' => 'EN_ATTENTE',
            'envoye_le' => now(),
        ];
    }
}
