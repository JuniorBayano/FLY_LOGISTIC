<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 4. Paiement, guichet, litiges : fichiers déposés, preuves de paiement, remises, litiges.
 * Les contrôles sur plusieurs colonnes de l'origine (remise par un tiers, litige résolu…) sont faits en PHP.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Captures de paiement et photos de litige
        Schema::create('fichier', function (Blueprint $table) {
            $table->id();
            $table->string('chemin', 500)->unique();
            $table->string('nom_origine');
            $table->string('type_mime', 100);
            $table->unsignedBigInteger('taille');
            $table->timestamp('depose_le')->useCurrent();
        });

        Schema::create('preuve_paiement', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('colis_id')->index('ix_preuve_colis')->constrained('colis');
            $table->foreignId('client_id')->constrained('client');
            $table->enum('objet', ['FRET', 'STOCKAGE'])->default('FRET');
            $table->enum('operateur', ['ORANGE_MONEY', 'MTN_MOMO']);
            // Code de transaction
            $table->string('reference', 100);
            $table->string('numero_payeur', 20);
            $table->unsignedBigInteger('montant_attendu');
            $table->foreignId('fichier_id')->constrained('fichier');
            $table->enum('statut', ['EN_ATTENTE', 'VALIDEE', 'REFUSEE'])->default('EN_ATTENTE')->index('ix_preuve_statut');
            $table->string('motif_refus')->nullable();
            $table->foreignId('traite_par_admin_id')->nullable()->constrained('admin');
            $table->timestamp('traite_le')->nullable();
            $table->timestamp('envoye_le')->useCurrent();
        });

        // Anti-doublon : une référence de transaction ne peut être validée qu'une fois (index partiel)
        DB::statement("CREATE UNIQUE INDEX ux_preuve_reference_validee ON preuve_paiement (upper(reference)) WHERE statut = 'VALIDEE'");

        Schema::create('remise', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colis_id')->unique()->constrained('colis');
            $table->foreignId('admin_id')->constrained('admin');
            $table->foreignId('agence_id')->constrained('agence');
            $table->timestamp('date')->useCurrent();
            // Jours payants
            $table->unsignedInteger('jours_stockage')->default(0);
            $table->unsignedBigInteger('frais_stockage')->default(0);
            // Règlement du stockage : AUCUN (pas de frais), ESPECES (guichet) ou MOBILE_MONEY (preuve validée)
            $table->enum('stockage_mode', ['AUCUN', 'ESPECES', 'MOBILE_MONEY'])->default('AUCUN');
            $table->foreignId('stockage_preuve_id')->nullable()->constrained('preuve_paiement');
            $table->boolean('cartons_verifies')->default(false);
            $table->boolean('piece_identite_verifiee')->default(false);
            $table->boolean('par_tiers')->default(false);
            $table->string('tiers_nom', 150)->nullable();
            $table->string('tiers_telephone', 20)->nullable();

            $table->index(['agence_id', 'date'], 'ix_remise_agence_date');
        });

        Schema::create('litige', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('colis_id')->constrained('colis');
            $table->foreignId('client_id')->index('ix_litige_client')->constrained('client');
            $table->enum('type', ['ENDOMMAGE', 'MANQUANT', 'MAUVAIS', 'CARTONS', 'RETARD', 'PAIEMENT', 'AUTRE']);
            $table->text('description');
            $table->enum('source', ['CLIENT', 'GUICHET']);
            $table->foreignId('ouvert_par_admin_id')->nullable()->constrained('admin');
            $table->enum('statut', ['OUVERT', 'EN_COURS', 'RESOLU'])->default('OUVERT')->index('ix_litige_statut');
            $table->timestamp('ouvert_le')->useCurrent();
            $table->enum('resolution_type', ['REMBOURSEMENT', 'GESTE_COMMERCIAL', 'REMPLACEMENT', 'SANS_SUITE'])->nullable();
            $table->unsignedBigInteger('resolution_montant')->nullable();
            $table->text('resolution_message')->nullable();
            $table->foreignId('resolu_par_admin_id')->nullable()->constrained('admin');
            $table->timestamp('resolu_le')->nullable();
        });

        Schema::create('litige_photo', function (Blueprint $table) {
            $table->foreignId('litige_id')->constrained('litige')->cascadeOnDelete();
            $table->foreignId('fichier_id')->constrained('fichier');

            $table->primary(['litige_id', 'fichier_id']);
        });

        Schema::create('litige_message', function (Blueprint $table) {
            $table->id();
            $table->foreignId('litige_id')->constrained('litige')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('admin');
            $table->foreignId('agence_id')->constrained('agence');
            $table->text('texte');
            $table->timestamp('date')->useCurrent();

            $table->index(['litige_id', 'date'], 'ix_litige_message');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('litige_message');
        Schema::dropIfExists('litige_photo');
        Schema::dropIfExists('litige');
        Schema::dropIfExists('remise');
        Schema::dropIfExists('preuve_paiement');
        Schema::dropIfExists('fichier');
    }
};
