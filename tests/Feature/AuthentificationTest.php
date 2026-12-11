<?php

use App\Models\Admin;
use App\Models\Client;
use App\Services\AuthService;
use Illuminate\Support\Facades\DB;

test('un client se connecte avec son numéro, même écrit avec +237 et des espaces', function () {
    $client = Client::factory()->create(['telephone' => '699412188']);

    $this->post('/connexion', ['identifiant' => '+237 699 41 21 88', 'motDePasse' => 'Fly@2026'])
        ->assertRedirect('/mes-colis');

    $this->assertAuthenticatedAs($client, 'client');
});

test('un admin se connecte avec son email, sans tenir compte des majuscules', function () {
    $admin = Admin::factory()->create(['email' => 'douala@fly-logistics.cm']);

    $this->post('/connexion', ['identifiant' => 'Douala@Fly-Logistics.cm', 'motDePasse' => 'Fly@2026'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($admin, 'admin');
    expect($admin->fresh()->derniere_connexion)->not->toBeNull();
});

test('le message est le même que le compte existe ou non', function (string $identifiant) {
    Client::factory()->create(['telephone' => '699412188']);

    $this->post('/connexion', ['identifiant' => $identifiant, 'motDePasse' => 'mauvais'])
        ->assertSessionHasErrors(['identifiant' => AuthService::IDENTIFIANTS_INCORRECTS]);

    $this->assertGuest('client');
})->with(['compte existant' => '699412188', 'compte inconnu' => '677000000']);

test('après 5 échecs sur un même compte, il est bloqué 15 minutes, même avec le bon mot de passe', function () {
    $admin = Admin::factory()->create(['email' => 'douala@fly-logistics.cm']);

    foreach (range(1, AuthService::ESSAIS_PAR_COMPTE) as $essai) {
        // L'identifiant écrit autrement compte pour le même compte
        $this->post('/connexion', ['identifiant' => $essai % 2 ? 'DOUALA@fly-logistics.cm' : 'douala@fly-logistics.cm', 'motDePasse' => 'mauvais'])
            ->assertSessionHasErrors(['identifiant' => AuthService::IDENTIFIANTS_INCORRECTS]);
    }

    $this->post('/connexion', ['identifiant' => 'douala@fly-logistics.cm', 'motDePasse' => 'Fly@2026'])
        ->assertSessionHasErrors(['identifiant' => 'Trop d’essais pour ce compte. Réessayez dans 15 minutes ou utilisez « Mot de passe oublié ».']);
    $this->assertGuest('admin');

    $this->travel(16)->minutes();
    $this->post('/connexion', ['identifiant' => 'douala@fly-logistics.cm', 'motDePasse' => 'Fly@2026'])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($admin, 'admin');
});

test('une fiche client sans mot de passe ne permet pas de se connecter', function () {
    Client::factory()->sansCompte()->create(['telephone' => '699887766']);

    $this->post('/connexion', ['identifiant' => '699887766', 'motDePasse' => ''])
        ->assertSessionHasErrors('motDePasse');
    $this->post('/connexion', ['identifiant' => '699887766', 'motDePasse' => 'nimporte'])
        ->assertSessionHasErrors(['identifiant' => AuthService::IDENTIFIANTS_INCORRECTS]);
});

test('un admin désactivé ne peut pas se connecter', function () {
    Admin::factory()->desactive()->create(['email' => 'b.etoa@fly-logistics.cm']);

    $this->post('/connexion', ['identifiant' => 'b.etoa@fly-logistics.cm', 'motDePasse' => 'Fly@2026'])
        ->assertSessionHasErrors(['identifiant' => AuthService::COMPTE_DESACTIVE]);

    $this->assertGuest('admin');
});

test('un admin désactivé pendant sa session est coupé à la requête suivante', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin')->get('/admin')->assertOk();

    $admin->update(['actif' => false]);

    $this->get('/admin')
        ->assertRedirect('/connexion')
        ->assertSessionHasErrors(['identifiant' => AuthService::COMPTE_DESACTIVE]);
    $this->assertGuest('admin');
});

test('chaque espace est réservé à son type de compte', function () {
    $this->get('/mes-colis')->assertRedirect('/connexion');
    $this->get('/admin')->assertRedirect('/connexion');

    $this->actingAs(Client::factory()->create(), 'client')->get('/admin')->assertRedirect('/mes-colis');
});

test('après connexion, la page demandée est rouverte seulement si elle est dans le bon espace', function () {
    $client = Client::factory()->create();
    $this->get('/admin')->assertRedirect('/connexion');

    $this->post('/connexion', ['identifiant' => $client->telephone, 'motDePasse' => 'Fly@2026'])
        ->assertRedirect('/mes-colis');
});

test('déjà connecté, la page de connexion renvoie vers son espace', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')->get('/connexion')->assertRedirect('/admin');
});

test('la déconnexion ferme la session', function () {
    $this->actingAs(Client::factory()->create(), 'client')
        ->post('/deconnexion')
        ->assertRedirect('/connexion');

    $this->assertGuest('client');
});

test('l’inscription crée le compte avec le code suivant et connecte le client', function () {
    DB::table('compteur')->insert(['nom' => 'CLIENT', 'valeur' => 745]);

    $this->post('/inscription', [
        'nom' => 'Marie Ngo', 'telephone' => '690 11 22 33', 'email' => 'Marie.Ngo@Gmail.com', 'ville' => 'Douala', 'motDePasse' => 'secret12',
    ])->assertRedirect('/mes-colis');

    $client = Client::where('telephone', '690112233')->firstOrFail();
    expect($client->code)->toBe('CL-0746')
        ->and($client->email)->toBe('marie.ngo@gmail.com');
    $this->assertAuthenticatedAs($client, 'client');
});

test('l’inscription complète la fiche créée par un admin, qui garde son code', function () {
    $fiche = Client::factory()->sansCompte()->create(['code' => 'CL-0731', 'telephone' => '699887766']);

    $this->post('/inscription', [
        'nom' => 'Jean-Paul Essomba', 'telephone' => '699887766', 'email' => 'jp@gmail.com', 'ville' => 'Yaoundé', 'motDePasse' => 'secret12',
    ])->assertRedirect('/mes-colis');

    expect(Client::count())->toBe(1)
        ->and($fiche->fresh()->code)->toBe('CL-0731')
        ->and($fiche->fresh()->aUnCompte())->toBeTrue();
});

test('l’inscription refuse un numéro déjà inscrit et un email déjà utilisé', function () {
    Client::factory()->create(['telephone' => '699412188', 'email' => 'alex.martin@mail.cm']);
    $donnees = ['nom' => 'Autre', 'ville' => 'Douala', 'motDePasse' => 'secret12'];

    $this->post('/inscription', [...$donnees, 'telephone' => '699412188', 'email' => 'autre@mail.cm'])
        ->assertSessionHasErrors('telephone');
    $this->post('/inscription', [...$donnees, 'telephone' => '677000000', 'email' => 'ALEX.MARTIN@mail.cm'])
        ->assertSessionHasErrors('email');
    $this->post('/inscription', [...$donnees, 'telephone' => '12345', 'email' => 'x@mail.cm'])
        ->assertSessionHasErrors('telephone');

    expect(Client::count())->toBe(1);
});

test('chaque page porte les en-têtes de sécurité', function () {
    $this->get('/connexion')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});
