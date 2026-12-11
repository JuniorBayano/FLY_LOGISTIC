<?php

use App\Mail\InvitationAdmin;
use App\Models\Admin;
use App\Models\Agence;
use App\Models\Client;
use App\Models\JournalAction;
use App\Models\Parametres;
use App\Services\ParametresService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->superAdmin = Admin::where('email', 'douala@fly-logistics.cm')->firstOrFail();
});

/** Écran Paramètres tel qu'envoyé par la page, avec des modifications */
function ecranParametres(callable $modifier): array
{
    $ecran = app(ParametresService::class)->lire();
    $modifier($ecran);

    return $ecran;
}

test('la configuration publique est partagée avec les pages', function () {
    $this->actingAs(Client::where('telephone', '699412188')->firstOrFail(), 'client')
        ->get('/adresse-chine')
        ->assertInertia(fn ($page) => $page
            ->component('client/AdresseChine')
            ->where('configuration.tarifs.aerien', 4120)
            ->where('configuration.tarifs.minimumAerien', '1.000')
            ->where('configuration.tarifs.rappels', [5, 7])
            ->where('configuration.adresses.AERIEN.ville', 'Guangzhou')
            ->has('configuration.agences', 3)
            ->where('auth.utilisateur.code', 'CL-0482'));
});

test('seul un super admin ouvre et enregistre les paramètres', function () {
    $admin = Admin::where('email', 'yaounde@fly-logistics.cm')->firstOrFail();

    $this->actingAs($admin, 'admin')->get('/admin/parametres')->assertRedirect('/admin');
    $this->actingAs($admin, 'admin')->put('/admin/parametres', [])->assertRedirect('/admin');
    $this->actingAs($this->superAdmin, 'admin')->get('/admin/parametres')
        ->assertInertia(fn ($page) => $page->component('admin/Parametres')->has('parametres.admins', 5));
});

test('l’enregistrement modifie les tarifs et le note dans le journal', function () {
    $ecran = ecranParametres(function (array &$e) {
        $e['tarifs']['aerien'] = 4500;
        $e['tarifs']['minimumMaritime'] = 0.15;
        $e['stockage']['rappels'] = [7, 5, 7];
        $e['paiement']['orangeMoney'] = '+237 690 11 22 33';
    });

    $this->actingAs($this->superAdmin, 'admin')->put('/admin/parametres', $ecran)->assertSessionHasNoErrors();

    $p = Parametres::charger();
    expect($p->tarif_aerien)->toBe(4500)
        ->and($p->minimum_maritime)->toBe('0.150')
        ->and($p->rappels_stockage)->toBe([5, 7])
        ->and($p->numero_orange_money)->toBe('690112233')
        ->and($p->modifie_par_admin_id)->toBe($this->superAdmin->id);

    $journal = JournalAction::sole();
    expect($journal->action)->toBe('PARAMETRES_MODIFIES')
        ->and($journal->details['sections'])->toBe(['tarifs', 'paiement'])
        ->and($journal->details['tarifs']['apres']['aerien'])->toBe(4500);
});

test('les règles de l’écran sont vérifiées et rien n’est enregistré en cas d’erreur', function (callable $modifier, string $champ) {
    $ecran = ecranParametres($modifier);

    $this->actingAs($this->superAdmin, 'admin')->put('/admin/parametres', $ecran)->assertSessionHasErrors($champ);

    expect(Parametres::charger()->tarif_aerien)->toBe(4120)
        ->and(JournalAction::count())->toBe(0);
})->with([
    'tarif à zéro' => [fn (array &$e) => $e['tarifs']['aerien'] = 0, 'tarifs.aerien'],
    'motif en double' => [function (array &$e) {
        $e['tarifs']['aerien'] = 5000;
        $e['paiement']['motifs'][] = 'capture illisible';
    }, 'paiement.motifs'],
    'numéro incomplet' => [fn (array &$e) => $e['paiement']['mtnMomo'] = '6700', 'paiement.mtnMomo'],
    'plus d’agence de retrait' => [function (array &$e) {
        $e['tarifs']['aerien'] = 5000;
        foreach ($e['agences'] as &$agence) {
            $agence['actif'] = $agence['pays'] === 'CHINE';
        }
    }, 'agences'],
    'se désactiver soi-même' => [function (array &$e) {
        $e['admins'] = array_map(fn ($a) => [...$a, 'actif' => $a['email'] === 'douala@fly-logistics.cm' ? false : $a['actif']], $e['admins']);
    }, 'admins'],
]);

test('on garde toujours au moins un super admin actif', function () {
    $autre = Admin::factory()->superAdmin()->create(['agence_id' => $this->superAdmin->agence_id]);
    $ecran = ecranParametres(fn (array &$e) => $e['admins'] = array_map(
        fn ($a) => [...$a, 'actif' => $a['id'] === $this->superAdmin->id ? false : $a['actif']],
        $e['admins'],
    ));

    $this->actingAs($autre, 'admin')->put('/admin/parametres', $ecran)->assertSessionHasNoErrors();
    expect($this->superAdmin->fresh()->actif)->toBeFalse();

    $ecran['admins'] = array_map(fn ($a) => [...$a, 'actif' => $a['id'] === $autre->id ? false : $a['actif']], $ecran['admins']);
    $this->actingAs($autre, 'admin')->put('/admin/parametres', $ecran)->assertSessionHasErrors('admins');
});

test('une nouvelle agence est ajoutée, une agence n’est jamais supprimée', function () {
    $ecran = ecranParametres(function (array &$e) {
        $e['agences'][] = ['id' => null, 'nom' => 'Kribi · Centre', 'pays' => null, 'adresse' => '', 'horaires' => null, 'note' => null, 'whatsapp' => '+237 690 00 00 02', 'actif' => true];
    });

    $this->actingAs($this->superAdmin, 'admin')->put('/admin/parametres', $ecran)->assertSessionHasNoErrors();

    $kribi = Agence::where('nom', 'Kribi · Centre')->sole();
    expect($kribi->pays)->toBe('CAMEROUN')
        ->and($kribi->whatsapp)->toBe('237690000002')
        ->and($kribi->adresse)->toBeNull()
        ->and(Agence::count())->toBe(6);
});

test('un super admin crée un admin, qui reçoit une invitation', function () {
    Mail::fake();
    $agence = Agence::where('nom', 'Douala · Port')->sole();

    $this->actingAs($this->superAdmin, 'admin')
        ->post('/admin/admins', ['nom' => 'Paul Mbida', 'email' => 'P.Mbida@fly-logistics.cm', 'agenceId' => $agence->id])
        ->assertSessionHasNoErrors();

    $admin = Admin::where('email', 'p.mbida@fly-logistics.cm')->sole();
    expect($admin->super_admin)->toBeFalse()
        ->and($admin->agence_id)->toBe($agence->id)
        ->and(JournalAction::where('action', 'ADMIN_CREE')->sole()->cible_code)->toBe('p.mbida@fly-logistics.cm');
    Mail::assertQueued(InvitationAdmin::class, fn ($mail) => $mail->hasTo('p.mbida@fly-logistics.cm') && $mail->invitePar === 'Admin Douala');

    $this->actingAs($this->superAdmin, 'admin')
        ->post('/admin/admins', ['nom' => 'Doublon', 'email' => 'p.mbida@fly-logistics.cm', 'agenceId' => $agence->id])
        ->assertSessionHasErrors(['email' => 'Un administrateur utilise déjà cet email.']);
});
