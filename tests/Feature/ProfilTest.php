<?php

use App\Models\Agence;
use App\Models\Client;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->agence = Agence::factory()->create();
    $this->client = Client::factory()->create(['email' => 'alex.martin@mail.cm', 'telephone' => '699412188']);
});

test('le client modifie son profil, sauf son numéro', function () {
    $this->actingAs($this->client, 'client')
        ->put('/profil', ['nom' => 'Alex Martin', 'email' => 'Alex@Mail.cm', 'ville' => 'Kribi', 'agenceId' => $this->agence->id, 'telephone' => '677000000'])
        ->assertSessionHasNoErrors();

    $client = $this->client->fresh();
    expect($client->nom)->toBe('Alex Martin')
        ->and($client->email)->toBe('alex@mail.cm')
        ->and($client->ville)->toBe('Kribi')
        ->and($client->agence_preferee_id)->toBe($this->agence->id)
        ->and($client->telephone)->toBe('699412188');
});

test('le profil refuse un email déjà pris et une agence fermée ou en Chine', function () {
    Client::factory()->create(['email' => 'pris@mail.cm']);
    $fermee = Agence::factory()->create(['actif' => false]);
    $chine = Agence::factory()->chine()->create();
    $donnees = ['nom' => 'Alex', 'email' => 'alex.martin@mail.cm', 'ville' => 'Douala', 'agenceId' => $this->agence->id];

    $this->actingAs($this->client, 'client')->put('/profil', [...$donnees, 'email' => 'PRIS@mail.cm'])->assertSessionHasErrors('email');
    $this->actingAs($this->client, 'client')->put('/profil', [...$donnees, 'agenceId' => $fermee->id])->assertSessionHasErrors('agenceId');
    $this->actingAs($this->client, 'client')->put('/profil', [...$donnees, 'agenceId' => $chine->id])->assertSessionHasErrors('agenceId');
});

test('le client change son mot de passe avec l’actuel', function () {
    $this->actingAs($this->client, 'client')
        ->put('/profil/mot-de-passe', ['actuel' => 'mauvais', 'nouveau' => 'nouveau1'])
        ->assertSessionHasErrors(['actuel' => 'Mot de passe actuel incorrect.']);
    $this->actingAs($this->client, 'client')
        ->put('/profil/mot-de-passe', ['actuel' => 'Fly@2026', 'nouveau' => 'Fly@2026'])
        ->assertSessionHasErrors('nouveau');

    $this->actingAs($this->client, 'client')
        ->put('/profil/mot-de-passe', ['actuel' => 'Fly@2026', 'nouveau' => 'nouveau1'])
        ->assertSessionHasNoErrors();

    expect(Hash::check('nouveau1', $this->client->fresh()->mot_de_passe_hash))->toBeTrue();
});

test('le profil est réservé aux clients', function () {
    $this->put('/profil', [])->assertRedirect('/connexion');
});
