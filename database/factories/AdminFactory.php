<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Agence;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    protected static ?string $motDePasse;

    /**
     * Admin actif, mot de passe « Fly@2026 ».
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mot_de_passe_hash' => static::$motDePasse ??= Hash::make('Fly@2026'),
            'agence_id' => Agence::factory(),
            'super_admin' => false,
            'actif' => true,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn (): array => ['super_admin' => true]);
    }

    public function desactive(): static
    {
        return $this->state(fn (): array => ['actif' => false]);
    }
}
