<?php

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Colis;
use App\Models\JournalAction;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->admin = Admin::factory()->create();
    $this->agence = Agence::where('pays', 'CAMEROUN')->where('actif', true)->firstOrFail();
});

test('l’annuaire calcule le solde : fret à payer ou refusé + stockage au-delà des jours gratuits', function () {
    $client = Client::factory()->create(['cree_le' => now()->addMinute()]);
    // 7 jours gratuits puis 500 FCFA par jour : 10 jours en agence → 3 jours payants
    Colis::factory()->for($client)->pretDepuis(10)->create(['montant' => 16000]);
    Colis::factory()->for($client)->create(['montant' => 5000, 'statut_paiement' => 'REFUSE']);
    Colis::factory()->for($client)->create(['montant' => 9000, 'statut_paiement' => 'PAYE']);
    Colis::factory()->for($client)->create(['montant' => 7000, 'statut_paiement' => 'PREUVE_ENVOYEE']);
    Colis::factory()->for($client)->create(['statut' => 'RETIRE', 'statut_paiement' => 'PAYE']);

    $this->actingAs($this->admin, 'admin')->get('/admin/clients')
        ->assertInertia(fn ($page) => $page->component('admin/Clients')
            ->where('clients.0.code', $client->code)
            ->where('clients.0.totalColis', 5)
            ->has('clients.0.colisActifs', 4)
            ->where('clients.0.stockage', 1500)
            ->where('clients.0.solde', 16000 + 5000 + 1500)
            ->where('clients.0.preuveEnvoyee', true));
});

test('un admin crée une fiche client sans compte, tracée dans le journal', function () {
    $this->actingAs($this->admin, 'admin')->from('/admin/clients')
        ->post('/admin/clients', ['nom' => 'Boutique Kamga', 'telephone' => '6 77 12 34 56', 'email' => 'Kamga@Mail.cm', 'ville' => 'Douala', 'agenceId' => $this->agence->id, 'professionnel' => true])
        ->assertRedirect('/admin/clients')
        ->assertInertiaFlash('resultat.nom', 'Boutique Kamga')
        ->assertInertiaFlash('resultat.compte', false);

    $client = Client::where('telephone', '677123456')->firstOrFail();
    expect($client->email)->toBe('kamga@mail.cm')
        ->and($client->professionnel)->toBeTrue()
        ->and($client->aUnCompte())->toBeFalse()
        ->and($client->code)->toMatch('/^CL-\d{4}$/')
        ->and(JournalAction::where('action', 'CLIENT_CREE')->where('cible_code', $client->code)->exists())->toBeTrue();
});

test('la fiche refuse un numéro ou un email déjà pris', function () {
    $existant = Client::factory()->create(['telephone' => '699000111', 'email' => 'pris@mail.cm']);
    $donnees = ['nom' => 'Nouveau', 'telephone' => '677000222', 'ville' => 'Douala', 'agenceId' => $this->agence->id];

    $this->actingAs($this->admin, 'admin')->post('/admin/clients', [...$donnees, 'telephone' => '699000111'])
        ->assertSessionHasErrors(['telephone' => "Ce numéro appartient déjà à {$existant->nom} ({$existant->code})."]);
    $this->actingAs($this->admin, 'admin')->post('/admin/clients', [...$donnees, 'email' => 'PRIS@mail.cm'])
        ->assertSessionHasErrors(['email' => 'Cet email appartient déjà à un client.']);
    $this->actingAs($this->admin, 'admin')->post('/admin/clients', [...$donnees, 'telephone' => '1234'])
        ->assertSessionHasErrors(['telephone' => 'Entrez les 9 chiffres du numéro.']);
});

test('un client ne voit pas l’annuaire', function () {
    $this->actingAs(Client::factory()->create(), 'client')->get('/admin/clients')->assertRedirect();
});
