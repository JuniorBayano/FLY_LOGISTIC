<?php

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Colis;
use App\Models\JournalAction;
use App\Models\Parametres;
use App\Models\RappelStockage;
use App\Models\Remise;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->agence = Agence::where('pays', 'CAMEROUN')->where('actif', true)->firstOrFail();
    $this->admin = Admin::factory()->create(['agence_id' => $this->agence->id]);
    $this->client = Client::factory()->create();
    // 7 jours gratuits puis 500 FCFA par jour ; remise bloquée si impayé
    Parametres::charger()->update(['jours_gratuits' => 7, 'stockage_par_jour' => 500, 'bloquer_remise_si_impaye' => true]);
});

/**
 * @return array<string, mixed>
 */
function verifications(array $modifs = []): array
{
    return ['cartons' => true, 'pieceIdentite' => true, 'whatsapp' => true, ...$modifs];
}

test('le guichet liste les colis prêts et les remises du jour de l’agence', function () {
    $pret = Colis::factory()->for($this->client)->pretDepuis(2)->create(['agence_retrait_id' => $this->agence->id]);

    $this->actingAs($this->admin, 'admin')->get('/admin/guichet')
        ->assertInertia(fn ($page) => $page->component('admin/RemiseGuichet')
            ->where('prets', fn ($prets) => collect($prets)->contains('code', $pret->code))
            ->has('remis'));
});

test('remise d’un colis payé : statut Retiré, historique, journal, et il disparaît des colis prêts', function () {
    $colis = Colis::factory()->for($this->client)->pretDepuis(2)->create(['statut_paiement' => 'PAYE', 'agence_retrait_id' => $this->agence->id]);

    $this->actingAs($this->admin, 'admin')->from('/admin/guichet')
        ->post("/admin/colis/{$colis->code}/remise", verifications())
        ->assertRedirect('/admin/guichet')
        ->assertInertiaFlash('resultat.frais', 0);

    $remise = Remise::where('colis_id', $colis->id)->firstOrFail();
    expect($colis->fresh()->statut)->toBe('RETIRE')
        ->and($remise->stockage_mode)->toBe('AUCUN')
        ->and($remise->agence_id)->toBe($this->agence->id)
        ->and(JournalAction::where('action', 'COLIS_REMIS')->where('cible_code', $colis->code)->exists())->toBeTrue();

    $this->actingAs($this->admin, 'admin')->get('/admin/guichet')
        ->assertInertia(fn ($page) => $page->where('remis.0.code', $colis->code)
            ->where('prets', fn ($prets) => ! collect($prets)->contains('code', $colis->code)));
    $this->actingAs($this->client, 'client')->get("/colis/{$colis->code}")
        ->assertInertia(fn ($page) => $page->has('colis.retireLe'));
    $this->actingAs($this->admin, 'admin')->get("/admin/colis/{$colis->code}")
        ->assertInertia(fn ($page) => $page->where('colis.historique.0.type', 'RETRAIT'));
});

test('les frais de stockage doivent être encaissés : 10 jours → 3 jours payants → 1 500 FCFA en espèces', function () {
    $colis = Colis::factory()->for($this->client)->pretDepuis(10)->create(['statut_paiement' => 'PAYE', 'agence_retrait_id' => $this->agence->id]);

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/remise", verifications())
        ->assertSessionHasErrors('general');
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/remise", verifications(['stockageEncaisse' => true]))
        ->assertInertiaFlash('resultat.frais', 1500);

    $remise = Remise::where('colis_id', $colis->id)->firstOrFail();
    expect($remise->jours_stockage)->toBe(3)->and($remise->stockage_mode)->toBe('ESPECES');
});

test('la remise exige paiement, cartons, pièce d’identité et un tiers complet', function () {
    $impaye = Colis::factory()->for($this->client)->pretDepuis(1)->create(['agence_retrait_id' => $this->agence->id]);
    $paye = Colis::factory()->for($this->client)->pretDepuis(1)->create(['statut_paiement' => 'PAYE', 'agence_retrait_id' => $this->agence->id]);
    $enRoute = Colis::factory()->for($this->client)->create(['statut' => 'EN_TRANSIT', 'statut_paiement' => 'PAYE']);

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$impaye->code}/remise", verifications())
        ->assertSessionHasErrors(['general' => 'Le paiement de ce colis n’est pas encore validé.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$paye->code}/remise", verifications(['cartons' => false, 'pieceIdentite' => false]))
        ->assertSessionHasErrors(['cartons', 'pieceIdentite']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$paye->code}/remise", verifications(['tiers' => ['nom' => 'Arlette', 'telephone' => '12']]))
        ->assertSessionHasErrors(['tiers.telephone' => 'Entrez les 9 chiffres du numéro du tiers.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$enRoute->code}/remise", verifications())
        ->assertSessionHasErrors(['general' => 'Ce colis n’est pas encore arrivé à l’agence.']);
    expect(Remise::whereIn('colis_id', [$impaye->id, $paye->id, $enRoute->id])->exists())->toBeFalse();

    // Retrait par un tiers
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$paye->code}/remise", verifications(['tiers' => ['nom' => 'Arlette Nkodo', 'telephone' => '699 55 44 11']]))
        ->assertSessionHasNoErrors();
    $remise = Remise::where('colis_id', $paye->id)->firstOrFail();
    expect($remise->par_tiers)->toBeTrue()->and($remise->tiers_telephone)->toBe('699554411');

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$paye->code}/remise", verifications())
        ->assertSessionHasErrors(['general' => 'Ce colis a déjà été remis au client.']);
});

test('sans blocage dans les paramètres, un colis non payé peut être remis', function () {
    Parametres::charger()->update(['bloquer_remise_si_impaye' => false]);
    $colis = Colis::factory()->for($this->client)->pretDepuis(1)->create(['agence_retrait_id' => $this->agence->id]);

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/remise", verifications())
        ->assertSessionHasNoErrors();
    expect($colis->fresh()->statut)->toBe('RETIRE');
});

test('un colis se remet seulement dans son agence de retrait, sauf par un super admin', function () {
    $ailleurs = Agence::factory()->create(['nom' => 'Bafoussam']);
    $colis = Colis::factory()->for($this->client)->pretDepuis(1)->create(['statut_paiement' => 'PAYE', 'agence_retrait_id' => $ailleurs->id]);

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/remise", verifications())
        ->assertSessionHasErrors(['general' => 'Ce colis se retire à l’agence Bafoussam : seul un admin de cette agence (ou un super admin) peut le remettre.']);
    expect($colis->fresh()->statut)->toBe('PRET_RETRAIT');

    $superAdmin = Admin::factory()->superAdmin()->create(['agence_id' => $this->agence->id]);
    $this->actingAs($superAdmin, 'admin')->post("/admin/colis/{$colis->code}/remise", verifications())
        ->assertSessionHasNoErrors();
    expect($colis->fresh()->statut)->toBe('RETIRE');
});

test('les rappels de stockage dus apparaissent au guichet ; un rappel fait est vu par les autres admins', function () {
    Parametres::charger()->update(['rappels_stockage' => [5, 7]]);
    $colis = Colis::factory()->for($this->client)->pretDepuis(6)->create(['agence_retrait_id' => $this->agence->id]);
    $autreAdmin = Admin::factory()->create(['agence_id' => $this->agence->id]);

    $rappelsDu = fn ($prets) => collect($prets)->firstWhere('code', $colis->code)['rappels'];

    $this->actingAs($this->admin, 'admin')->get('/admin/guichet')
        ->assertInertia(fn ($page) => $page->where('prets', fn ($prets) => $rappelsDu($prets) === [['jour' => 5, 'fait' => null]]));

    $this->actingAs($this->admin, 'admin')->from('/admin/guichet')
        ->post("/admin/colis/{$colis->code}/rappels", ['jour' => 5])
        ->assertRedirect('/admin/guichet')
        ->assertInertiaFlash('resultat.jour', 5);

    $rappel = RappelStockage::where('colis_id', $colis->id)->firstOrFail();
    expect($rappel->admin_id)->toBe($this->admin->id)
        ->and($rappel->agence_id)->toBe($this->agence->id)
        ->and(JournalAction::where('action', 'RAPPEL_STOCKAGE')->where('cible_code', $colis->code)->exists())->toBeTrue();

    $this->actingAs($autreAdmin, 'admin')->get('/admin/guichet')
        ->assertInertia(fn ($page) => $page->where('prets', fn ($prets) => $rappelsDu($prets)[0]['fait']['par'] === $this->admin->nom));
    $this->actingAs($autreAdmin, 'admin')->post("/admin/colis/{$colis->code}/rappels", ['jour' => 5])
        ->assertSessionHasErrors(['general' => "Ce rappel a déjà été fait par {$this->admin->nom}."]);
});

test('un rappel ne se fait ni trop tôt, ni à un jour non prévu, ni sur un colis retiré', function () {
    Parametres::charger()->update(['rappels_stockage' => [5, 7]]);
    $colis = Colis::factory()->for($this->client)->pretDepuis(6)->create();
    $retire = Colis::factory()->for($this->client)->create(['statut' => 'RETIRE']);

    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/rappels", ['jour' => 7])
        ->assertSessionHasErrors(['general' => 'Ce rappel est prévu au jour 7 : il est encore trop tôt.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$colis->code}/rappels", ['jour' => 3])
        ->assertSessionHasErrors(['general' => 'Aucun rappel n’est prévu au jour 3.']);
    $this->actingAs($this->admin, 'admin')->post("/admin/colis/{$retire->code}/rappels", ['jour' => 5])
        ->assertSessionHasErrors(['general' => 'Ce colis n’attend plus à l’agence.']);
    expect(RappelStockage::count())->toBe(0);
});
