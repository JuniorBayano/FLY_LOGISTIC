<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 5. Sécurité et traçabilité : journal des actions, jetons de réinitialisation,
 * et compteurs des codes lisibles (remplacent les séquences PostgreSQL seq_code_*).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_action', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admin');
            $table->foreignId('agence_id')->constrained('agence');
            // COLIS_CREE, PAIEMENT_VALIDE…
            $table->string('action', 50);
            // COLIS, CLIENT, PARAMETRES…
            $table->string('cible_type', 30)->nullable();
            // FL-9842-CMR, email d'un admin…
            $table->string('cible_code', 150)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('date')->useCurrent()->index('ix_journal_date');

            $table->index(['cible_type', 'cible_code'], 'ix_journal_cible');
        });

        // Soit un client, soit un admin (contrôlé en PHP) ; le jeton n'est jamais stocké en clair
        Schema::create('jeton_reinitialisation', function (Blueprint $table) {
            $table->id();
            $table->string('jeton_hash', 100)->unique();
            $table->foreignId('client_id')->nullable()->constrained('client')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admin')->cascadeOnDelete();
            $table->timestamp('cree_le')->useCurrent();
            $table->timestamp('expire_le');
            $table->timestamp('utilise_le')->nullable();
        });

        // CLIENT → CL-0746, ANNONCE → AN-122, PREUVE → PP-502, LITIGE → LT-017 : valeur = dernier numéro attribué
        Schema::create('compteur', function (Blueprint $table) {
            $table->string('nom', 30)->primary();
            $table->unsignedBigInteger('valeur')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compteur');
        Schema::dropIfExists('jeton_reinitialisation');
        Schema::dropIfExists('journal_action');
    }
};
