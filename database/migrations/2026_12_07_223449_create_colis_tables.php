<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 3. Colis : annonces, colis, historique des étapes, rappels de stockage (V2).
 */
return new class extends Migration
{
    private const ETAPES = ['RECU_CHINE', 'EN_TRANSIT', 'DEDOUANEMENT', 'PRET_RETRAIT', 'RETIRE'];

    public function up(): void
    {
        Schema::create('annonce', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('client_id')->index('ix_annonce_client')->constrained('client');
            $table->string('description');
            $table->enum('fret', ['AERIEN', 'MARITIME']);
            $table->unsignedInteger('cartons');
            $table->string('fournisseur', 150)->nullable();
            $table->string('suivi_fournisseur', 100)->nullable();
            $table->foreignId('agence_retrait_id')->constrained('agence');
            $table->enum('statut', ['EN_ATTENTE', 'RECU', 'ANNULEE'])->default('EN_ATTENTE')->index('ix_annonce_statut');
            $table->timestamp('cree_le')->useCurrent();
            $table->timestamp('annulee_le')->nullable();
        });

        Schema::create('colis', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('client_id')->index('ix_colis_client')->constrained('client');
            $table->foreignId('annonce_id')->nullable()->unique()->constrained('annonce');
            $table->string('description');
            $table->enum('fret', ['AERIEN', 'MARITIME']);
            $table->unsignedInteger('cartons');
            $table->unsignedBigInteger('valeur_declaree')->nullable();
            $table->decimal('quantite', 10, 3);
            $table->decimal('quantite_facturee', 10, 3);
            // Copie du tarif à la création du colis
            $table->unsignedInteger('tarif_applique');
            $table->unsignedBigInteger('montant');
            $table->foreignId('agence_retrait_id')->constrained('agence');
            $table->enum('statut', self::ETAPES)->default('RECU_CHINE')->index('ix_colis_statut');
            $table->string('position')->nullable();
            $table->date('arrivee_estimee')->nullable();
            $table->enum('statut_paiement', ['A_PAYER', 'PREUVE_ENVOYEE', 'REFUSE', 'PAYE'])->default('A_PAYER');
            // Arrivée à l'agence : départ du calcul du stockage
            $table->timestamp('pret_depuis')->nullable();
            $table->foreignId('cree_par_admin_id')->constrained('admin');
            $table->timestamp('cree_le')->useCurrent();
            $table->timestamp('modifie_le')->useCurrent();

            $table->index(['agence_retrait_id', 'statut'], 'ix_colis_agence_statut');
        });

        Schema::create('historique_colis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colis_id')->constrained('colis')->cascadeOnDelete();
            $table->enum('statut', self::ETAPES);
            $table->string('lieu')->nullable();
            $table->timestamp('date')->useCurrent();
            $table->foreignId('admin_id')->constrained('admin');
            $table->foreignId('agence_id')->constrained('agence');
            $table->boolean('whatsapp_propose')->default(false);

            $table->index(['colis_id', 'date'], 'ix_historique_colis');
        });

        // Un rappel fait par un admin : les autres le voient comme fait (un seul rappel par colis et par jour)
        Schema::create('rappel_stockage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colis_id')->constrained('colis')->cascadeOnDelete();
            $table->unsignedInteger('jour');
            $table->foreignId('admin_id')->constrained('admin');
            $table->foreignId('agence_id')->constrained('agence');
            $table->timestamp('fait_le')->useCurrent();

            $table->unique(['colis_id', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rappel_stockage');
        Schema::dropIfExists('historique_colis');
        Schema::dropIfExists('colis');
        Schema::dropIfExists('annonce');
    }
};
