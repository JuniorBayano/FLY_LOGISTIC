<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected static ?string $motDePasse;

    /**
     * Client inscrit, mot de passe « Fly@2026 ».
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'CL-'.fake()->unique()->numerify('9###'),
            'nom' => fake()->name(),
            'telephone' => fake()->unique()->numerify('6########'),
            'email' => fake()->unique()->safeEmail(),
            'ville' => 'Douala',
            'professionnel' => false,
            'mot_de_passe_hash' => static::$motDePasse ??= Hash::make('Fly@2026'),
            'inscrit_le' => now(),
            'cree_le' => now(),
        ];
    }

    /** Fiche créée par un admin, pas encore inscrite */
    public function sansCompte(): static
    {
        return $this->state(fn (): array => ['mot_de_passe_hash' => null, 'inscrit_le' => null, 'email' => null]);
    }
}
