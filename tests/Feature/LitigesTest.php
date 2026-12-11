<?php

use App\Models\Admin;
use App\Models\Annonce;
use App\Models\Client;
use App\Models\Colis;
use App\Models\JournalAction;
use App\Models\Litige;
use App\Models\PreuvePaiement;
use App\Services\CompteursAdmin;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    Storage::fake('local');
    $this->client = Client::factory()->create();
    $this->admin = Admin::factory()->create();
});

function photo(): UploadedFile
{
    return UploadedFile::fake()->create('carton.jpg', 200, 'image/jpeg');
}

test('le client signale un problème : référence LT suivante, photos rangées', function () {
    $colis = Colis::factory()->for($this->client)->create();

    $this->actingAs($this->client, 'client')->from("/colis/{$colis->code}/probleme")
        ->post("/colis/{$colis->code}/litiges", ['type' => 'ENDOMMAGE', 'description' => 'Le carton est arrivé écrasé.', 'photos' => [photo(), photo()]])
        ->assertRedirect("/colis/{$colis->code}/probleme")
        ->assertInertiaFlash('resultat.code');

    $litige = Litige::where('colis_id', $colis->id)->firstOrFail();
    expect($litige->code)->toMatch('/^LT-\d{3,}$/')
        ->and($litige->source)->toBe('CLIENT')
        ->and($litige->photos)->toHaveCount(2);
    Storage::disk('local')->assertExists($litige->photos->first()->chemin);
});

test('le signalement exige une photo pour un colis abîmé, et jamais sur le colis d’un autre', function () {
    $colis = Colis::factory()->for($this->client)->create();
    $autre = Colis::factory()->create();

    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/litiges", ['type' => 'MANQUANT', 'description' => 'Il manque deux paires.'])
        ->assertSessionHasErrors(['photos' => 'Ajoutez au moins une photo pour ce type de problème.']);
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/litiges", ['type' => 'RETARD', 'description' => 'court'])
        ->assertSessionHasErrors(['description' => 'Expliquez le problème en quelques mots (10 caractères minimum).']);
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/litiges", ['type' => 'RETARD', 'description' => 'Douze jours au lieu de sept.', 'photos' => [photo(), photo(), photo(), photo()]])
        ->assertSessionHasErrors(['photos' => '3 photos maximum.']);
    $this->actingAs($this->client, 'client')->post("/colis/{$autre->code}/litiges", ['type' => 'RETARD', 'description' => 'Douze jours au lieu de sept.'])
        ->assertSessionHasErrors(['general' => 'Colis introuvable.']);

    // Retard : photo facultative
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/litiges", ['type' => 'RETARD', 'description' => 'Douze jours au lieu de sept.'])
        ->assertSessionHasNoErrors();
    expect(Litige::where('colis_id', $autre->id)->exists())->toBeFalse();
});

test('au guichet, l’admin ouvre un litige avec photo obligatoire, tracé dans le journal', function () {
    $colis = Colis::factory()->for($this->client)->pretDepuis(1)->create();

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/litiges", ['type' => 'CARTONS', 'description' => 'Un carton manque.'])
        ->assertSessionHasErrors(['photos' => 'Une photo est obligatoire.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/litiges", ['type' => 'CARTONS', 'description' => 'Un carton manque.', 'photos' => [photo()]])
        ->assertInertiaFlash('resultat.motif', 'Nombre de cartons incorrect')
        ->assertInertiaFlash('resultat.source', 'GUICHET')
        ->assertInertiaFlash('resultat.ouvertPar.nom', $this->admin->nom);

    $litige = Litige::where('colis_id', $colis->id)->firstOrFail();
    expect(JournalAction::where('action', 'LITIGE_OUVERT')->where('cible_code', $litige->code)->exists())->toBeTrue();
});

test('suivi : prise en charge, note, puis résolution avec montant', function () {
    $litige = Litige::factory()->create();

    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/prise-en-charge")->assertSessionHasNoErrors();
    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/prise-en-charge")
        ->assertSessionHasErrors(['general' => 'Ce litige est déjà pris en charge.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/notes", ['texte' => 'Vol reporté, confirmé par la Chine.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/resolution", ['type' => 'GESTE_COMMERCIAL', 'commentaire' => 'Remise sur le prochain envoi.'])
        ->assertSessionHasErrors(['montant' => 'Indiquez le montant.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/resolution", ['type' => 'GESTE_COMMERCIAL', 'montant' => 5000, 'commentaire' => 'Remise sur le prochain envoi.'])
        ->assertInertiaFlash('resultat.statut', 'RESOLU')
        ->assertInertiaFlash('resultat.resolution.type', 'Geste commercial')
        ->assertInertiaFlash('resultat.resolution.montant', 5000);

    $this->actingAs($this->admin, 'admin')->get('/admin/litiges')
        ->assertInertia(fn ($page) => $page->component('admin/Litiges')
            ->where('litiges', fn ($litiges) => collect($litiges)->firstWhere('id', $litige->code)['suivi'][1]['texte'] === 'Vol reporté, confirmé par la Chine.'));
    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/notes", ['texte' => 'Trop tard'])
        ->assertSessionHasErrors(['general' => 'Ce litige est déjà résolu.']);
    expect(JournalAction::where('action', 'LITIGE_RESOLU')->where('cible_code', $litige->code)->value('details'))
        ->toBe(['resolution' => 'GESTE_COMMERCIAL', 'montant' => 5000]);
});

test('sans suite : pas de montant enregistré', function () {
    $litige = Litige::factory()->create();

    $this->actingAs($this->admin, 'admin')->post("/admin/litiges/{$litige->code}/resolution", ['type' => 'SANS_SUITE', 'montant' => 900, 'commentaire' => 'Réclamation non fondée.'])
        ->assertSessionHasNoErrors();
    expect($litige->fresh()->resolution_montant)->toBeNull();
});

test('les photos d’un litige ne sont servies qu’aux admins, et seulement celles du litige', function () {
    $colis = Colis::factory()->for($this->client)->create();
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/litiges", ['type' => 'ENDOMMAGE', 'description' => 'Le carton est arrivé écrasé.', 'photos' => [photo()]]);
    $litige = Litige::where('colis_id', $colis->id)->firstOrFail();
    $autre = Litige::factory()->create();
    $fichier = $litige->photos->first();

    $this->actingAs($this->client, 'client')->get("/admin/litiges/{$litige->code}/photos/{$fichier->id}")->assertRedirect();
    $this->actingAs($this->admin, 'admin')->get("/admin/litiges/{$litige->code}/photos/{$fichier->id}")->assertOk();
    $this->actingAs($this->admin, 'admin')->get("/admin/litiges/{$autre->code}/photos/{$fichier->id}")->assertNotFound();
});

test('les compteurs du portail viennent de la base, et pas pour un client', function () {
    $this->actingAs($this->client, 'client')->get('/mes-colis')
        ->assertInertia(fn ($page) => $page->where('compteurs', null));
    $avant = app(CompteursAdmin::class)->calculer();
    Annonce::factory()->create();
    PreuvePaiement::factory()->create();
    Litige::factory()->create(['type' => 'PAIEMENT', 'ouvert_le' => now()->addMinute()]);
    Colis::factory()->pretDepuis(1)->create();

    $this->actingAs($this->admin, 'admin')->get('/admin/annonces')
        ->assertInertia(fn ($page) => $page
            ->where('compteurs.annonces', $avant['annonces'] + 1)
            ->where('compteurs.preuves', $avant['preuves'] + 1)
            ->where('compteurs.litiges', $avant['litiges'] + 1)
            ->where('compteurs.guichet', $avant['guichet'] + 1)
            ->where('compteurs.dernierLitige', 'Paiement')
            // Démo : PP-500 reprend le code de transaction déjà validé de PP-480
            ->where('compteurs.doublons', 1));
});
