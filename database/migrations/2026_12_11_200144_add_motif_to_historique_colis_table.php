<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retour à une étape précédente (réservé au super admin) : le motif est gardé dans l'historique du colis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historique_colis', function (Blueprint $table) {
            $table->string('motif', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('historique_colis', function (Blueprint $table) {
            $table->dropColumn('motif');
        });
    }
};
