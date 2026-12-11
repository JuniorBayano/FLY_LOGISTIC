<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colis spécial : l'admin précise ce qu'il contient, choisit l'unité (kg ou pièce en aérien, m³ en maritime)
 * et fixe lui-même le prix par unité (copié dans tarif_applique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colis', function (Blueprint $table) {
            $table->boolean('special')->default(false);
            $table->string('contenu', 255)->nullable();
            // Rempli seulement pour un colis spécial ; sinon kg (aérien) ou m³ (maritime)
            $table->enum('unite', ['KG', 'PIECE', 'M3'])->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('colis', function (Blueprint $table) {
            $table->dropColumn(['special', 'contenu', 'unite']);
        });
    }
};
