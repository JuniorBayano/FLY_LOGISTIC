<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2. Paramètres : réglages (une seule ligne, id = 1), adresses Chine, motifs de refus.
 * Montants en FCFA (entiers), minimums en kg / m³ (3 décimales).
 * Les contrôles « > 0 » / « >= 0 » de l'origine sont faits par la validation PHP.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->default(1)->primary();
            $table->unsignedInteger('tarif_aerien');
            $table->decimal('minimum_aerien', 10, 3);
            $table->unsignedInteger('tarif_maritime');
            $table->decimal('minimum_maritime', 10, 3);
            $table->unsignedInteger('jours_gratuits');
            $table->unsignedInteger('stockage_par_jour');
            $table->boolean('bloquer_remise_si_impaye')->default(true);
            $table->string('nom_compte_paiement', 100);
            $table->string('numero_orange_money', 20);
            $table->string('numero_mtn_momo', 20);
            $table->boolean('wa_reception')->default(true);
            $table->boolean('wa_statut')->default(true);
            $table->boolean('wa_paiement_valide')->default(true);
            $table->boolean('wa_paiement_refuse')->default(true);
            $table->boolean('wa_relance')->default(false);
            // Jours (depuis l'arrivée en agence) où un rappel WhatsApp est dû, ex. [5, 7] (INTEGER[] dans l'origine)
            $table->json('rappels_stockage')->default('[5,7]');
            $table->timestamp('modifie_le')->useCurrent();
            $table->foreignId('modifie_par_admin_id')->nullable()->constrained('admin');
        });

        // Exactement une adresse par mode de fret
        Schema::create('adresse_chine', function (Blueprint $table) {
            $table->id();
            $table->enum('fret', ['AERIEN', 'MARITIME'])->unique();
            $table->string('ville', 100);
            $table->string('adresse_chinois');
            $table->string('adresse_latin');
            $table->string('code_postal', 20)->nullable();
            $table->string('contact_nom', 100)->nullable();
            $table->string('contact_telephone', 30)->nullable();
        });

        Schema::create('motif_refus', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 150)->unique();
            $table->integer('ordre')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motif_refus');
        Schema::dropIfExists('adresse_chine');
        Schema::dropIfExists('parametres');
    }
};
