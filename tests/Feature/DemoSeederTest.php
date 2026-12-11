<?php

use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('la démo calcule les montants avec l’arrondi supérieur', function () {
    $this->seed(DemoSeeder::class);

    expect(DB::table('colis')->where('code', 'FL-9842-CMR')->value('montant'))->toEqual(58600)
        ->and(DB::table('preuve_paiement')->where('code', 'PP-501')->value('montant_attendu'))->toEqual(58600);
});

test('les codes continuent après ceux de la démo', function () {
    $this->seed(DemoSeeder::class);

    expect(DB::table('compteur')->pluck('valeur', 'nom')->all())
        ->toEqual(['ANNONCE' => 121, 'CLIENT' => 745, 'LITIGE' => 16, 'PREUVE' => 501]);
});

test('la démo ne se recharge pas sur une base déjà remplie', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(DB::table('agence')->count())->toBe(5)
        ->and(DB::table('colis')->count())->toBe(15);
});

test('une référence de transaction ne peut être validée qu’une fois', function () {
    $this->seed(DemoSeeder::class);
    $preuve = (array) DB::table('preuve_paiement')->where('code', 'PP-480')->first();

    DB::table('preuve_paiement')->insert([
        ...collect($preuve)->except('id')->all(),
        'code' => 'PP-999',
        'reference' => strtolower($preuve['reference']),
    ]);
})->throws(QueryException::class);
