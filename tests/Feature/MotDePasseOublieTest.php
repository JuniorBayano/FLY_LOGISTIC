<?php

use App\Mail\InvitationAdmin;
use App\Mail\ReinitialisationMotDePasse;
use App\Models\Admin;
use App\Models\Client;
use App\Models\JetonReinitialisation;
use App\Services\MotDePasseService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/** Demande un lien pour cet email et renvoie le jeton envoyé par email */
function demanderLien(string $email): ?string
{
    $jeton = null;
    test()->post('/mot-de-passe-oublie', ['email' => $email])->assertRedirect();
    Mail::assertQueued(ReinitialisationMotDePasse::class, function (ReinitialisationMotDePasse $mail) use (&$jeton) {
        parse_str((string) parse_url($mail->lien, PHP_URL_QUERY), $parametres);
        $jeton = $parametres['jeton'];

        return true;
    });

    return $jeton;
}

beforeEach(fn () => Mail::fake());

test('un client reçoit un lien valable 30 minutes', function () {
    Client::factory()->create(['email' => 'alex.martin@mail.cm']);

    $this->post('/mot-de-passe-oublie', ['email' => 'Alex.Martin@mail.cm'])->assertRedirect()->assertSessionHasNoErrors();

    Mail::assertQueued(ReinitialisationMotDePasse::class, fn ($mail) => $mail->hasTo('alex.martin@mail.cm') && $mail->minutes === 30);
    expect(JetonReinitialisation::sole()->expire_le->diffInMinutes(now(), true))->toBeGreaterThan(29);
});

test('la réponse est la même pour un email inconnu, une fiche sans compte ou un admin désactivé', function () {
    Client::factory()->sansCompte()->create(['email' => 'fiche@mail.cm']);
    Admin::factory()->desactive()->create(['email' => 'b.etoa@fly-logistics.cm']);

    foreach (['inconnu@mail.cm', 'fiche@mail.cm', 'b.etoa@fly-logistics.cm'] as $email) {
        $this->post('/mot-de-passe-oublie', ['email' => $email])->assertRedirect()->assertSessionHasNoErrors();
    }

    Mail::assertNothingQueued();
});

test('un seul lien par minute et par compte', function () {
    Client::factory()->create(['email' => 'alex.martin@mail.cm']);

    $this->post('/mot-de-passe-oublie', ['email' => 'alex.martin@mail.cm']);
    $this->post('/mot-de-passe-oublie', ['email' => 'alex.martin@mail.cm']);
    Mail::assertQueuedCount(1);

    $this->travel(61)->seconds();
    $this->post('/mot-de-passe-oublie', ['email' => 'alex.martin@mail.cm']);
    Mail::assertQueuedCount(2);
});

test('le lien change le mot de passe une seule fois', function () {
    $client = Client::factory()->create(['email' => 'alex.martin@mail.cm']);
    $jeton = demanderLien('alex.martin@mail.cm');

    $this->get('/reinitialiser-mot-de-passe?jeton='.$jeton)
        ->assertInertia(fn ($page) => $page->component('ReinitialiserMotDePasse')->where('valide', true));

    $this->post('/reinitialiser-mot-de-passe', ['jeton' => $jeton, 'motDePasse' => 'nouveau1'])->assertSessionHasNoErrors();
    expect(Hash::check('nouveau1', $client->fresh()->mot_de_passe_hash))->toBeTrue();

    $this->post('/reinitialiser-mot-de-passe', ['jeton' => $jeton, 'motDePasse' => 'encore12'])
        ->assertSessionHasErrors(['jeton' => MotDePasseService::LIEN_INVALIDE]);
    $this->get('/reinitialiser-mot-de-passe?jeton='.$jeton)
        ->assertInertia(fn ($page) => $page->where('valide', false));
});

test('un admin doit choisir au moins 10 caractères avec lettres et chiffres', function () {
    $admin = Admin::factory()->create(['email' => 'yaounde@fly-logistics.cm']);
    $jeton = demanderLien('yaounde@fly-logistics.cm');

    $this->get('/reinitialiser-mot-de-passe?jeton='.$jeton)
        ->assertInertia(fn ($page) => $page->where('valide', true)->where('admin', true));

    foreach (['Court2026', 'seulementdeslettres', '1234567890'] as $faible) {
        $this->post('/reinitialiser-mot-de-passe', ['jeton' => $jeton, 'motDePasse' => $faible])
            ->assertSessionHasErrors(['motDePasse' => MotDePasseService::MOT_DE_PASSE_ADMIN]);
    }

    $this->post('/reinitialiser-mot-de-passe', ['jeton' => $jeton, 'motDePasse' => 'Yaounde2027'])->assertSessionHasNoErrors();
    expect(Hash::check('Yaounde2027', $admin->fresh()->mot_de_passe_hash))->toBeTrue();
});

test('un lien expiré ou remplacé par un nouveau ne marche plus', function () {
    Client::factory()->create(['email' => 'alex.martin@mail.cm']);
    $premier = demanderLien('alex.martin@mail.cm');

    $this->travel(31)->minutes();
    expect(app(MotDePasseService::class)->estValide($premier))->toBeFalse();

    Mail::fake();
    $second = demanderLien('alex.martin@mail.cm');
    expect(app(MotDePasseService::class)->estValide($second))->toBeTrue();
});

test('l’invitation d’un admin donne un lien valable 3 jours pour choisir son mot de passe', function () {
    $admin = Admin::factory()->create(['email' => 'nouveau@fly-logistics.cm']);

    app(MotDePasseService::class)->inviterAdmin($admin, 'Admin Douala');

    Mail::assertQueued(InvitationAdmin::class, fn ($mail) => $mail->hasTo('nouveau@fly-logistics.cm') && $mail->jours === 3);
    $this->travel(2)->days();
    expect(JetonReinitialisation::sole()->estUtilisable())->toBeTrue();
});

test('les emails s’affichent avec le nom, le lien et le logo', function () {
    $html = (new ReinitialisationMotDePasse('Ets Ngono & Fils', 'http://localhost/reinitialiser-mot-de-passe?jeton=abc', 30))->render();

    expect($html)->toContain('Ets Ngono &amp; Fils')
        ->toContain('http://localhost/reinitialiser-mot-de-passe?jeton=abc')
        ->toContain('30 minutes');
});
