<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Organisation : agences, administrateurs, clients (repris de V1__schema.sql).
 * Emails enregistrés en minuscules par l'application, d'où un index unique simple.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agence', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100)->unique();
            $table->enum('pays', ['CHINE', 'CAMEROUN']);
            $table->string('adresse')->nullable();
            $table->string('horaires', 100)->nullable();
            $table->string('note')->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->boolean('actif')->default(true);
        });

        Schema::create('admin', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('email', 150)->unique('ux_admin_email');
            $table->string('mot_de_passe_hash', 100);
            $table->foreignId('agence_id')->constrained('agence');
            $table->boolean('super_admin')->default(false);
            $table->boolean('actif')->default(true);
            $table->timestamp('cree_le')->useCurrent();
            $table->timestamp('derniere_connexion')->nullable();
        });

        Schema::create('client', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('nom', 150);
            $table->string('telephone', 20)->unique();
            $table->string('email', 150)->nullable()->unique('ux_client_email');
            $table->string('ville', 50);
            $table->string('quartier', 100)->nullable();
            $table->foreignId('agence_preferee_id')->nullable()->constrained('agence');
            $table->boolean('professionnel')->default(false);
            // NULL = fiche créée par un admin, pas encore inscrit
            $table->string('mot_de_passe_hash', 100)->nullable();
            $table->timestamp('inscrit_le')->nullable();
            $table->timestamp('cree_le')->useCurrent();
            $table->foreignId('cree_par_admin_id')->nullable()->constrained('admin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client');
        Schema::dropIfExists('admin');
        Schema::dropIfExists('agence');
    }
};
