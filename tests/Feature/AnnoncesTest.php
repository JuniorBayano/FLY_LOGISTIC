<?php

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Annonce;
use App\Models\Client;
use App\Models\Colis;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->agence = Agence::where('pays', 'CAMEROUN')->where('actif', true)->firstOrFail();
    $this->client = Client::factory()->create();
});

test('le client annonce un colis : code suivant, suivi en majuscules sans espaces', function () {
    $avant = (int) DB::table('compteur')->where('nom', 'ANNONCE')->value('valeur');

    $this->actingAs($this->client, 'client')->from('/annoncer')
        ->post('/annonces', ['fret' => 'MARITIME', 'description' => 'Pièces auto', 'cartons' => 3, 'fournisseur' => ' ', 'suivi' => 'sf 1234 abc', 'agenceId' => $this->agence->id])
        ->assertRedirect('/annoncer')
        ->assertInertiaFlash('resultat.code', sprintf('AN-%03d', $avant + 1))
        ->assertInertiaFlash('resultat.suivi', 'SF1234ABC');

    $annonce = Annonce::where('client_id', $this->client->id)->firstOrFail();
    expect($annonce->fournisseur)->toBeNull()->and($annonce->statut)->toBe('EN_ATTENTE');
});

test('l’annonce est validée', function () {
    $this->actingAs($this->client, 'client')
        ->post('/annonces', ['fret' => 'BATEAU', 'description' => 'ab', 'cartons' => 1000, 'agenceId' => 99999])
        ->assertSessionHasErrors([
            'fret' => "Choisissez le mode d'envoi.",
            'description' => 'Décrivez le contenu du colis (3 caractères au moins).',
            'cartons' => '999 cartons au maximum.',
        ]);
    $this->actingAs($this->client, 'client')
        ->post('/annonces', ['fret' => 'AERIEN', 'description' => 'Sacs', 'cartons' => 1, 'agenceId' => 99999])
        ->assertSessionHasErrors(['agenceId' => 'Choisissez une agence de retrait ouverte.']);
});

test('le client voit ses annonces, et le colis créé pour une annonce reçue', function () {
    $recue = Annonce::factory()->for($this->client)->create(['statut' => 'RECU', 'agence_retrait_id' => $this->agence->id]);
    $colis = Colis::factory()->for($this->client)->create(['annonce_id' => $recue->id]);
    Annonce::factory()->create(); // d'un autre client

    $this->actingAs($this->client, 'client')->get('/annoncer')
        ->assertInertia(fn ($page) => $page->component('client/AnnoncerColis')
            ->has('annonces', 1)
            ->where('annonces.0.colis', $colis->code));
});

test('le client annule une annonce en attente, seulement la sienne', function () {
    $annonce = Annonce::factory()->for($this->client)->create();
    $recue = Annonce::factory()->for($this->client)->create(['statut' => 'RECU']);
    $autre = Annonce::factory()->create();

    $this->actingAs($this->client, 'client')->post("/annonces/{$annonce->code}/annuler")
        ->assertInertiaFlash('resultat.statut', 'ANNULEE');
    expect($annonce->fresh()->annulee_le)->not->toBeNull();

    $this->actingAs($this->client, 'client')->post("/annonces/{$annonce->code}/annuler")
        ->assertSessionHasErrors(['general' => 'Cette annonce est déjà annulée.']);
    $this->actingAs($this->client, 'client')->post("/annonces/{$recue->code}/annuler")
        ->assertSessionHasErrors(['general' => "Ce colis a déjà été reçu en Chine : l'annonce ne peut plus être annulée."]);
    $this->actingAs($this->client, 'client')->post("/annonces/{$autre->code}/annuler")
        ->assertSessionHasErrors(['general' => 'Annonce introuvable.']);
    expect($autre->fresh()->statut)->toBe('EN_ATTENTE');
});

test('l’admin voit toutes les annonces avec le client', function () {
    $annonce = Annonce::factory()->for($this->client)->create(['cree_le' => now()->addMinute()]);

    $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/annonces')
        ->assertInertia(fn ($page) => $page->component('admin/Annonces')
            ->where('annonces.0.code', $annonce->code)
            ->where('annonces.0.client.telephone', $this->client->telephone));
});
