<?php

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Annonce;
use App\Models\Client;
use App\Models\Colis;
use App\Models\JournalAction;
use App\Models\Parametres;
use App\Services\FactureService;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->admin = Admin::factory()->create();
    $this->agence = Agence::where('pays', 'CAMEROUN')->where('actif', true)->firstOrFail();
    $this->client = Client::factory()->create(['agence_preferee_id' => $this->agence->id]);
});

/**
 * @return array<string, mixed>
 */
function expedition(array $modifs = []): array
{
    return [
        'agenceId' => test()->agence->id,
        'description' => 'Téléphones',
        'fret' => 'AERIEN',
        'cartons' => 2,
        'quantite' => '0.4',
        'whatsapp' => true,
        ...$modifs,
    ];
}

test('l’admin crée une expédition : prix calculé par le serveur, annonce liée reçue, historique et journal', function () {
    $annonce = Annonce::factory()->for($this->client)->create();
    Parametres::charger()->update(['tarif_aerien' => 4120, 'minimum_aerien' => '1.000']);

    $this->actingAs($this->admin, 'admin')->from('/admin/expeditions/nouvelle')
        ->post('/admin/colis', expedition(['clientCode' => strtolower($this->client->code), 'annonceCode' => $annonce->code]))
        ->assertRedirect('/admin/expeditions/nouvelle')
        ->assertInertiaFlash('resultat.statut', 'RECU_CHINE')
        ->assertInertiaFlash('resultat.annonce', $annonce->code);

    $colis = Colis::where('client_id', $this->client->id)->firstOrFail();
    // 0,4 kg → minimum 1 kg × 4 120 = 4 120 → arrondi à 4 200
    expect($colis->code)->toMatch('/^FL-\d{4}-CMR$/')
        ->and($colis->quantite)->toBe('0.400')
        ->and($colis->quantite_facturee)->toBe('1.000')
        ->and($colis->montant)->toBe(4200)
        ->and($colis->position)->toStartWith('Entrepôt ')
        ->and($annonce->fresh()->statut)->toBe('RECU')
        ->and($colis->historique()->count())->toBe(1)
        ->and(JournalAction::where('action', 'COLIS_CREE')->where('cible_code', $colis->code)->value('details'))
        ->toBe(['client' => $this->client->code, 'montant' => 4200, 'annonce' => $annonce->code]);
});

test('l’expédition crée la fiche d’un nouveau client', function () {
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition(['nouveauClient' => ['nom' => 'Mme Ngo', 'telephone' => '655443322', 'ville' => 'Yaoundé']]))
        ->assertSessionHasNoErrors();

    $client = Client::where('telephone', '655443322')->firstOrFail();
    expect($client->aUnCompte())->toBeFalse()
        ->and(Colis::where('client_id', $client->id)->exists())->toBeTrue();
});

test('l’expédition refuse un client ambigu, une annonce d’un autre client ou déjà traitée', function () {
    $this->actingAs($this->admin, 'admin')->post('/admin/colis', expedition())
        ->assertSessionHasErrors(['clientCode' => 'Choisissez un client existant ou créez-en un nouveau.']);
    $this->actingAs($this->admin, 'admin')->post('/admin/colis', expedition(['clientCode' => 'CL-0000']))
        ->assertSessionHasErrors(['clientCode' => 'Client introuvable.']);

    $autre = Annonce::factory()->create();
    $annulee = Annonce::factory()->for($this->client)->create(['statut' => 'ANNULEE']);
    $this->actingAs($this->admin, 'admin')->post('/admin/colis', expedition(['clientCode' => $this->client->code, 'annonceCode' => $autre->code]))
        ->assertSessionHasErrors(['annonceCode' => "Cette annonce n'appartient pas à ce client."]);
    $this->actingAs($this->admin, 'admin')->post('/admin/colis', expedition(['clientCode' => $this->client->code, 'annonceCode' => $annulee->code]))
        ->assertSessionHasErrors(['annonceCode' => 'Cette annonce a été annulée par le client.']);

    Client::factory()->create(['telephone' => '655443322']);
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition(['nouveauClient' => ['nom' => 'Mme Ngo', 'telephone' => '655443322', 'ville' => 'Yaoundé']]))
        ->assertSessionHasErrors('nouveauClient.telephone');

    expect(Colis::count())->toBe(Colis::whereNotIn('client_id', [$this->client->id])->count());
});

test('changer d’étape : position par défaut, début du stockage, historique et journal', function () {
    $colis = Colis::factory()->for($this->client)->create(['agence_retrait_id' => $this->agence->id]);

    $this->actingAs($this->admin, 'admin')->from('/admin')
        ->patch("/admin/colis/{$colis->code}/etape", ['statut' => 'PRET_RETRAIT', 'whatsapp' => true])
        ->assertRedirect('/admin')
        ->assertInertiaFlash('resultat.position', 'Agence '.$this->agence->nom);

    $colis->refresh();
    expect($colis->statut)->toBe('PRET_RETRAIT')
        ->and($colis->pret_depuis)->not->toBeNull()
        ->and(JournalAction::where('action', 'COLIS_ETAPE')->value('details'))
        ->toBe(['avant' => 'RECU_CHINE', 'apres' => 'PRET_RETRAIT', 'lieu' => 'Agence '.$this->agence->nom]);

    // Rien à changer : pas de nouvelle ligne d'historique
    $avant = $colis->historique()->count();
    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$colis->code}/etape", ['statut' => 'PRET_RETRAIT']);
    expect($colis->historique()->count())->toBe($avant);
});

test('revenir à une étape précédente : super admin seulement, avec un motif gardé dans l’historique', function () {
    $colis = Colis::factory()->for($this->client)->pretDepuis(12)->create(['agence_retrait_id' => $this->agence->id]);
    $retour = ['statut' => 'DEDOUANEMENT', 'arriveeEstimee' => '2027-01-10'];

    // Un admin ne peut pas effacer les jours de stockage en faisant reculer le colis
    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$colis->code}/etape", $retour)
        ->assertSessionHasErrors(['general' => 'Revenir à une étape précédente est réservé au super admin.']);

    $superAdmin = Admin::factory()->superAdmin()->create();
    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}/etape", [...$retour, 'motif' => ' '])
        ->assertSessionHasErrors(['motif' => 'Expliquez pourquoi le colis revient en arrière.']);
    expect($colis->fresh()->statut)->toBe('PRET_RETRAIT')->and($colis->fresh()->pret_depuis)->not->toBeNull();

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}/etape", [...$retour, 'motif' => 'Marqué prêt par erreur'])
        ->assertInertiaFlash('resultat.historique.0.motif', 'Marqué prêt par erreur');
    expect($colis->fresh()->pret_depuis)->toBeNull()
        ->and($colis->fresh()->arrivee_estimee->toDateString())->toBe('2027-01-10')
        ->and(JournalAction::where('action', 'COLIS_ETAPE')->where('cible_code', $colis->code)->value('details'))
        ->toMatchArray(['avant' => 'PRET_RETRAIT', 'apres' => 'DEDOUANEMENT', 'motif' => 'Marqué prêt par erreur']);
});

test('la remise (RETIRE) se fait au guichet, et un colis retiré ne bouge plus', function () {
    $colis = Colis::factory()->create();
    $retire = Colis::factory()->create(['statut' => 'RETIRE']);

    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$colis->code}/etape", ['statut' => 'RETIRE'])
        ->assertSessionHasErrors('general');
    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$retire->code}/etape", ['statut' => 'EN_TRANSIT'])
        ->assertSessionHasErrors(['general' => 'Ce colis a déjà été remis au client.']);
    expect($colis->fresh()->statut)->toBe('RECU_CHINE');
});

test('le client voit ses colis, jamais celui d’un autre', function () {
    $mien = Colis::factory()->for($this->client)->pretDepuis(2)->create();
    $autre = Colis::factory()->create();

    $this->actingAs($this->client, 'client')->get('/mes-colis')
        ->assertInertia(fn ($page) => $page->component('client/MesColis')->has('colis', 1)->where('colis.0.code', $mien->code));
    $this->actingAs($this->client, 'client')->get("/colis/{$mien->code}")
        ->assertInertia(fn ($page) => $page->component('client/DetailColis')->where('colis.code', $mien->code)->has('colis.gratuitJusquau'));
    $this->actingAs($this->client, 'client')->get("/colis/{$autre->code}")
        ->assertInertia(fn ($page) => $page->component('client/DetailColis')->where('colis', null));
});

test('l’admin voit le tableau de bord et le détail avec l’historique', function () {
    $colis = Colis::factory()->for($this->client)->create();
    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$colis->code}/etape", ['statut' => 'EN_TRANSIT']);

    $this->actingAs($this->admin, 'admin')->get('/admin')
        ->assertInertia(fn ($page) => $page->component('admin/TableauDeBord')->has('colis'));
    $this->actingAs($this->admin, 'admin')->get("/admin/colis/{$colis->code}")
        ->assertInertia(fn ($page) => $page->component('admin/DetailColisAdmin')
            ->where('colis.historique.0.type', 'CREATION')
            ->where('colis.historique.0.statut', 'EN_TRANSIT')
            ->where('colis.historique.0.par.nom', $this->admin->nom));
    $this->actingAs($this->admin, 'admin')->get('/admin/colis/FL-0000-CMR')
        ->assertInertia(fn ($page) => $page->where('colis', null));
});

test('colis spécial en aérien : prix par pièce fixé par l’admin, sans minimum, arrondi à la centaine supérieure', function () {
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition([
            'clientCode' => $this->client->code, 'quantite' => '3',
            'special' => true, 'contenu' => '3 drones DJI Mini', 'unite' => 'PIECE', 'prixUnitaire' => 12345,
        ]))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('resultat.special', true)
        ->assertInertiaFlash('resultat.unite', 'PIECE');

    $colis = Colis::where('client_id', $this->client->id)->firstOrFail();
    // 3 × 12 345 = 37 035 → 37 100
    expect($colis->special)->toBeTrue()
        ->and($colis->contenu)->toBe('3 drones DJI Mini')
        ->and($colis->quantite_facturee)->toBe('3.000')
        ->and($colis->tarif_applique)->toBe(12345)
        ->and($colis->montant)->toBe(37100);

    $this->actingAs($this->client, 'client')->get("/colis/{$colis->code}")
        ->assertInertia(fn ($page) => $page->where('colis.special', true)->where('colis.contenu', '3 drones DJI Mini')->where('colis.unite', 'PIECE'));
});

test('colis spécial en maritime : prix par m³ ; une petite quantité n’a pas de minimum', function () {
    Parametres::charger()->update(['minimum_maritime' => '1.000']);

    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition([
            'clientCode' => $this->client->code, 'fret' => 'MARITIME', 'quantite' => '0.5',
            'special' => true, 'contenu' => 'Moto en pièces détachées', 'unite' => 'M3', 'prixUnitaire' => 250000,
        ]))
        ->assertSessionHasNoErrors();

    $colis = Colis::where('client_id', $this->client->id)->firstOrFail();
    expect($colis->quantite_facturee)->toBe('0.500')->and($colis->montant)->toBe(125000);
});

test('colis spécial : contenu, prix et unité compatibles avec le mode d’envoi sont exigés', function () {
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition(['clientCode' => $this->client->code, 'special' => true]))
        ->assertSessionHasErrors(['contenu', 'unite', 'prixUnitaire']);
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition(['clientCode' => $this->client->code, 'fret' => 'MARITIME', 'special' => true, 'contenu' => 'Meubles', 'unite' => 'PIECE', 'prixUnitaire' => 5000]))
        ->assertSessionHasErrors(['unite' => 'En maritime, le prix se fixe par m³.']);
    $this->actingAs($this->admin, 'admin')
        ->post('/admin/colis', expedition(['clientCode' => $this->client->code, 'quantite' => '2.5', 'special' => true, 'contenu' => 'Téléphones', 'unite' => 'PIECE', 'prixUnitaire' => 5000]))
        ->assertSessionHasErrors(['quantite' => 'Entrez un nombre entier de pièces.']);

    expect(Colis::where('client_id', $this->client->id)->exists())->toBeFalse();
});

test('le super admin corrige un colis : prix recalculé au tarif d’origine, motif au journal et dans l’historique', function () {
    Parametres::charger()->update(['tarif_aerien' => 9999, 'minimum_aerien' => '1.000']);
    $colis = Colis::factory()->for($this->client)->create(['agence_retrait_id' => $this->agence->id, 'description' => 'Téléphones']);
    $superAdmin = Admin::factory()->superAdmin()->create();
    $correction = [
        'description' => 'Téléphones et coques',
        'cartons' => 3,
        'quantite' => '2.5',
        'agenceId' => $this->agence->id,
        'motif' => 'Poids mal saisi à la réception',
    ];

    // Réservé au super admin
    $this->actingAs($this->admin, 'admin')->patch("/admin/colis/{$colis->code}", $correction)->assertRedirect('/admin');
    expect($colis->fresh()->cartons)->toBe($colis->cartons);

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}", [...$correction, 'motif' => ''])
        ->assertSessionHasErrors('motif');

    // 2,5 kg × 8 000 (tarif appliqué à la création, pas le tarif actuel) = 20 000
    $this->actingAs($superAdmin, 'admin')->from("/admin/colis/{$colis->code}")->patch("/admin/colis/{$colis->code}", $correction)
        ->assertRedirect("/admin/colis/{$colis->code}")
        ->assertInertiaFlash('resultat.montant', 20000)
        ->assertInertiaFlash('resultat.historique.0.type', 'CORRECTION')
        ->assertInertiaFlash('resultat.historique.0.motif', 'Poids mal saisi à la réception');

    $colis->refresh();
    expect($colis->description)->toBe('Téléphones et coques')
        ->and($colis->cartons)->toBe(3)
        ->and($colis->quantite)->toBe('2.500')
        ->and($colis->tarif_applique)->toBe(8000)
        ->and(JournalAction::where('action', 'COLIS_CORRIGE')->where('cible_code', $colis->code)->value('details'))
        ->toBe([
            'changements' => [
                'Description : Téléphones → Téléphones et coques',
                'Cartons : 1 → 3',
                'Quantité : 2 → 2.5',
                'Montant : '.FactureService::fcfa(16000).' → '.FactureService::fcfa(20000),
            ],
            'motif' => 'Poids mal saisi à la réception',
        ]);

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}", $correction)
        ->assertSessionHasErrors(['general' => 'Rien n’a changé : modifiez au moins un champ.']);
});

test('correction : un colis payé garde son montant, un colis remis ne se corrige plus', function () {
    $superAdmin = Admin::factory()->superAdmin()->create();
    $paye = Colis::factory()->for($this->client)->create(['agence_retrait_id' => $this->agence->id, 'statut_paiement' => 'PAYE']);
    $retire = Colis::factory()->for($this->client)->create(['agence_retrait_id' => $this->agence->id, 'statut' => 'RETIRE']);
    $correction = fn (Colis $colis, array $modifs = []): array => [
        'description' => $colis->description,
        'cartons' => $colis->cartons,
        'quantite' => $colis->quantite,
        'agenceId' => $this->agence->id,
        'motif' => 'Erreur de saisie',
        ...$modifs,
    ];

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$paye->code}", $correction($paye, ['quantite' => '3']))
        ->assertSessionHasErrors(['general' => 'Ce colis est déjà payé : son montant ne peut plus changer.']);
    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$paye->code}", $correction($paye, ['cartons' => 4]))
        ->assertSessionHasNoErrors();
    expect($paye->fresh()->cartons)->toBe(4)->and($paye->fresh()->montant)->toBe($paye->montant);

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$retire->code}", $correction($retire, ['cartons' => 4]))
        ->assertSessionHasErrors(['general' => 'Ce colis a déjà été remis au client : il ne se corrige plus.']);
});

test('correction d’un colis spécial : nouveau prix par unité', function () {
    $superAdmin = Admin::factory()->superAdmin()->create();
    $colis = Colis::factory()->for($this->client)->create([
        'agence_retrait_id' => $this->agence->id, 'special' => true, 'contenu' => 'Perruques', 'unite' => 'PIECE',
        'quantite' => '10.000', 'quantite_facturee' => '10.000', 'tarif_applique' => 1500, 'montant' => 15000,
    ]);
    $correction = ['description' => $colis->description, 'cartons' => 1, 'quantite' => '10', 'agenceId' => $this->agence->id,
        'contenu' => 'Perruques', 'unite' => 'PIECE', 'motif' => 'Prix négocié avec le client'];

    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}", [...$correction, 'prixUnitaire' => null])
        ->assertSessionHasErrors(['prixUnitaire' => 'Entrez le prix par unité (en FCFA).']);
    $this->actingAs($superAdmin, 'admin')->patch("/admin/colis/{$colis->code}", [...$correction, 'prixUnitaire' => 1250])
        ->assertInertiaFlash('resultat.montant', 12500)
        ->assertInertiaFlash('resultat.tarifApplique', 1250);
});
