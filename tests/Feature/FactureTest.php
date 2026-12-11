<?php

use App\Models\Admin;
use App\Models\Client;
use App\Models\Colis;
use App\Services\FactureService;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
});

test('le client télécharge la facture PDF de son colis, pas celle d’un autre', function () {
    $client = Client::factory()->create();
    $mien = Colis::factory()->for($client)->create();
    $autre = Colis::factory()->create();

    $reponse = $this->actingAs($client, 'client')->get("/colis/{$mien->code}/facture")->assertOk();
    expect($reponse->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($reponse->headers->get('Content-Disposition'))->toContain("Facture-{$mien->code}.pdf")
        ->and($reponse->getContent())->toStartWith('%PDF');

    $this->actingAs($client, 'client')->get("/colis/{$autre->code}/facture")->assertNotFound();
});

test('l’admin télécharge la facture de n’importe quel colis', function () {
    $colis = Colis::factory()->create(['statut_paiement' => 'PAYE', 'valeur_declaree' => 150000]);

    $this->actingAs(Admin::factory()->create(), 'admin')->get("/admin/colis/{$colis->code}/facture")
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

test('la facture détaille le minimum facturé et l’arrondi', function () {
    // 0,4 kg facturé 1 kg à 4 120 FCFA → 4 120 + arrondi 80 = 4 200
    $colis = Colis::factory()->create(['quantite' => '0.400', 'quantite_facturee' => '1.000', 'tarif_applique' => 4120, 'montant' => 4200]);

    $html = view('facture', app(FactureService::class)->donneesVue($colis->fresh()))->render();

    expect($html)->toContain('Minimum facturé (réel : 0,4 kg)')
        ->toContain("+ 80\u{00A0}FCFA")
        ->toContain("4\u{00A0}200\u{00A0}FCFA")
        ->toContain('À PAYER');
});

test('la facture d’un colis spécial montre le contenu et le prix par pièce', function () {
    // 40 pièces × 3 500 FCFA = 140 000, sans minimum
    $colis = Colis::factory()->create([
        'special' => true, 'contenu' => '40 téléphones Samsung A15', 'unite' => 'PIECE',
        'quantite' => '40.000', 'quantite_facturee' => '40.000', 'tarif_applique' => 3500, 'montant' => 140000,
    ]);

    $html = view('facture', app(FactureService::class)->donneesVue($colis->fresh()))->render();

    expect($html)->toContain('colis spécial')
        ->toContain('Contenu : 40 téléphones Samsung A15')
        ->toContain('40 pièces')
        ->toContain("3\u{00A0}500\u{00A0}FCFA / pièce")
        ->not->toContain('Minimum facturé');
});
