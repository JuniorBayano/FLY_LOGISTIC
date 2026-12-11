<?php

use App\Services\CalculFret;

test('le montant est arrondi à la centaine supérieure', function () {
    // 14,2 kg × 4 120 = 58 504 → 58 600
    expect(CalculFret::calculer('14.2', '1', 4120))->toBe([
        'quantite' => '14.200',
        'quantiteFacturee' => '14.200',
        'tarif' => 4120,
        'montant' => 58600,
    ]);
});

test('un montant déjà rond reste inchangé', function () {
    // 2 m³ × 123 000 = 246 000
    expect(CalculFret::calculer('2', '0.1', 123000)['montant'])->toBe(246000);
});

test('la quantité facturée ne descend pas sous le minimum', function () {
    $calcul = CalculFret::calculer('0.05', '0.100', 123000);

    expect($calcul['quantite'])->toBe('0.050')
        ->and($calcul['quantiteFacturee'])->toBe('0.100')
        ->and($calcul['montant'])->toBe(12300);
});

test('la quantité accepte la virgule et est arrondie au millième le plus proche', function () {
    expect(CalculFret::calculer('3,4005', '0.1', 1000)['quantite'])->toBe('3.401')
        ->and(CalculFret::calculer('3.4004', '0.1', 1000)['quantite'])->toBe('3.400');
});

test('une quantité invalide est refusée', function () {
    CalculFret::calculer('abc', '1', 4120);
})->throws(InvalidArgumentException::class);
