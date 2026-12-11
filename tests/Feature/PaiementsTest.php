<?php

use App\Models\Admin;
use App\Models\Client;
use App\Models\Colis;
use App\Models\JournalAction;
use App\Models\PreuvePaiement;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    Storage::fake('local');
    $this->client = Client::factory()->create(['telephone' => '699000111']);
    $this->admin = Admin::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function preuve(array $modifs = []): array
{
    return [
        'operateur' => 'ORANGE_MONEY',
        'transaction' => 'pp261004.0941.a7731',
        'payeur' => '6 99 00 01 11',
        'fichier' => UploadedFile::fake()->create('recu.jpg', 300, 'image/jpeg'),
        ...$modifs,
    ];
}

test('le client envoie sa preuve : capture rangée, code PP suivant, colis en vérification', function () {
    $colis = Colis::factory()->for($this->client)->create(['montant' => 58500]);

    $this->actingAs($this->client, 'client')->from("/colis/{$colis->code}/payer")
        ->post("/colis/{$colis->code}/preuves", preuve())
        ->assertRedirect("/colis/{$colis->code}/payer")
        ->assertInertiaFlash('resultat.code');

    $preuve = PreuvePaiement::where('colis_id', $colis->id)->firstOrFail();
    expect($preuve->reference)->toBe('PP261004.0941.A7731')
        ->and($preuve->numero_payeur)->toBe('699000111')
        ->and($preuve->montant_attendu)->toBe(58500)
        ->and($preuve->code)->toMatch('/^PP-\d{3,}$/')
        ->and($colis->fresh()->statut_paiement)->toBe('PREUVE_ENVOYEE');
    Storage::disk('local')->assertExists($preuve->fichier->chemin);
});

test('la preuve est refusée sans capture, pour un colis payé ou d’un autre client', function () {
    $paye = Colis::factory()->for($this->client)->create(['statut_paiement' => 'PAYE']);
    $autre = Colis::factory()->create();
    $colis = Colis::factory()->for($this->client)->create();

    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/preuves", preuve(['fichier' => null, 'transaction' => '12']))
        ->assertSessionHasErrors(['fichier' => 'Ajoutez la capture de votre paiement.', 'transaction' => 'Recopiez le code de transaction reçu par SMS.']);
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/preuves", preuve(['fichier' => UploadedFile::fake()->create('gros.jpg', 6000, 'image/jpeg')]))
        ->assertSessionHasErrors(['fichier' => 'Image trop lourde (5 Mo maximum).']);
    $this->actingAs($this->client, 'client')->post("/colis/{$paye->code}/preuves", preuve())
        ->assertSessionHasErrors(['general' => 'Ce colis est déjà payé.']);
    $this->actingAs($this->client, 'client')->post("/colis/{$autre->code}/preuves", preuve())
        ->assertSessionHasErrors(['general' => 'Colis introuvable.']);

    expect(PreuvePaiement::whereIn('colis_id', [$paye->id, $autre->id, $colis->id])->exists())->toBeFalse();
});

test('l’admin voit la file d’attente avec le doublon signalé', function () {
    $validee = PreuvePaiement::factory()->create(['statut' => 'VALIDEE', 'reference' => 'MP1', 'traite_le' => now()]);
    $suspecte = PreuvePaiement::factory()->create(['reference' => 'mp1', 'envoye_le' => now()->subYear()]);

    $this->actingAs($this->admin, 'admin')->get('/admin/paiements')
        ->assertInertia(fn ($page) => $page->component('admin/ValiderPaiements')
            ->where('preuves.0.id', $suspecte->code)
            ->where('preuves.0.doublon.colis', $validee->colis->code)
            ->where('preuves.0.capture.url', route('admin.preuves.capture', $suspecte->code)));
});

test('valider : le colis est payé, le journal tracé, la preuve ne se traite qu’une fois', function () {
    $preuve = PreuvePaiement::factory()->create();

    $this->actingAs($this->admin, 'admin')->post("/admin/preuves/{$preuve->code}/valider")
        ->assertInertiaFlash('resultat.statut', 'VALIDEE');

    expect($preuve->fresh()->traite_par_admin_id)->toBe($this->admin->id)
        ->and($preuve->colis->fresh()->statut_paiement)->toBe('PAYE')
        ->and(JournalAction::where('action', 'PAIEMENT_VALIDE')->where('cible_code', $preuve->colis->code)->exists())->toBeTrue();

    $this->actingAs($this->admin, 'admin')->post("/admin/preuves/{$preuve->code}/valider")
        ->assertSessionHasErrors(['general' => 'Cette preuve a déjà été traitée.']);
});

test('un code de transaction déjà validé bloque la validation', function () {
    PreuvePaiement::factory()->create(['statut' => 'VALIDEE', 'reference' => 'MP999999.0001.Z0001']);
    $doublon = PreuvePaiement::factory()->create(['reference' => 'mp999999.0001.z0001']);

    $this->actingAs($this->admin, 'admin')->post("/admin/preuves/{$doublon->code}/valider")
        ->assertSessionHasErrors('general');
    expect($doublon->fresh()->statut)->toBe('EN_ATTENTE');
});

test('refuser : motif obligatoire, montré au client qui peut renvoyer une preuve', function () {
    $colis = Colis::factory()->for($this->client)->create(['statut_paiement' => 'PREUVE_ENVOYEE']);
    $preuve = PreuvePaiement::factory()->create(['colis_id' => $colis->id]);

    $this->actingAs($this->admin, 'admin')->post("/admin/preuves/{$preuve->code}/refuser", ['motif' => ''])
        ->assertSessionHasErrors(['motif' => 'Choisissez le motif à envoyer au client.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/preuves/{$preuve->code}/refuser", ['motif' => 'Montant incorrect'])
        ->assertSessionHasNoErrors();

    expect($colis->fresh()->statut_paiement)->toBe('REFUSE');
    $this->actingAs($this->client, 'client')->get("/colis/{$colis->code}/payer")
        ->assertInertia(fn ($page) => $page->component('client/PayerColis')->where('colis.motifRefus', 'Montant incorrect'));
    $this->actingAs($this->client, 'client')->post("/colis/{$colis->code}/preuves", preuve(['transaction' => 'NOUVEAU123']))
        ->assertSessionHasNoErrors();
    $this->actingAs($this->admin, 'admin')->get("/admin/colis/{$colis->code}")
        ->assertInertia(fn ($page) => $page->has('colis.historique', 3) // preuve, refus, nouvelle preuve
            ->where('colis.historique.1.type', 'PAIEMENT_REFUSE'));
});

test('la capture n’est servie qu’aux admins', function () {
    $preuve = PreuvePaiement::factory()->create();
    Storage::disk('local')->put($preuve->fichier->chemin, 'image');

    $this->actingAs($this->client, 'client')->get("/admin/preuves/{$preuve->code}/capture")->assertRedirect();
    $this->actingAs($this->admin, 'admin')->get("/admin/preuves/{$preuve->code}/capture")->assertOk();
});
