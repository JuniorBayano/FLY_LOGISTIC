<?php

use App\Mail\InvitationAdmin;
use App\Mail\ReinitialisationMotDePasse;
use App\Models\Admin;
use App\Models\JournalAction;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->superAdmin = Admin::where('email', 'douala@fly-logistics.cm')->firstOrFail();
    $this->admin = Admin::factory()->create(['agence_id' => $this->superAdmin->agence_id]);
});

test('un super admin donne puis retire le rôle de super admin, noté au journal', function () {
    $this->actingAs($this->superAdmin, 'admin')->from('/admin/parametres')
        ->post("/admin/admins/{$this->admin->id}/role", ['superAdmin' => true])
        ->assertRedirect('/admin/parametres')
        ->assertInertiaFlash('resultat.superAdmin', true);
    expect($this->admin->fresh()->super_admin)->toBeTrue();

    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$this->admin->id}/role", ['superAdmin' => false])
        ->assertSessionHasNoErrors();
    expect($this->admin->fresh()->super_admin)->toBeFalse()
        ->and(JournalAction::where('cible_code', $this->admin->email)->pluck('action')->all())->toBe(['ADMIN_PROMU', 'ADMIN_RETROGRADE']);
});

test('on ne change ni son propre rôle, ni celui d’un compte désactivé', function () {
    $desactive = Admin::factory()->desactive()->create();

    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$this->superAdmin->id}/role", ['superAdmin' => false])
        ->assertSessionHasErrors(['general' => 'Vous ne pouvez pas changer votre propre rôle.']);
    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$desactive->id}/role", ['superAdmin' => true])
        ->assertSessionHasErrors(['general' => 'Réactivez d’abord ce compte.']);
    expect($this->superAdmin->fresh()->super_admin)->toBeTrue()->and($desactive->fresh()->super_admin)->toBeFalse();
});

test('le lien envoyé est une invitation si l’admin ne s’est jamais connecté, sinon une réinitialisation', function () {
    Mail::fake();
    $connecte = Admin::factory()->create(['derniere_connexion' => now()->subDay()]);

    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$this->admin->id}/lien")
        ->assertInertiaFlash('resultat.type', 'INVITATION');
    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$connecte->id}/lien")
        ->assertInertiaFlash('resultat.type', 'REINITIALISATION');

    Mail::assertQueued(InvitationAdmin::class, fn ($mail) => $mail->hasTo($this->admin->email));
    Mail::assertQueued(ReinitialisationMotDePasse::class, fn ($mail) => $mail->hasTo($connecte->email) && $mail->minutes === 30);
    expect(JournalAction::where('action', 'ADMIN_LIEN_ENVOYE')->count())->toBe(2);

    // Un envoi par minute au plus
    $this->actingAs($this->superAdmin, 'admin')->post("/admin/admins/{$connecte->id}/lien")
        ->assertSessionHasErrors(['general' => 'Un lien vient d’être envoyé à cet admin. Réessayez dans une minute.']);
});

test('le journal d’un admin liste ses actions, la plus récente en haut', function () {
    JournalAction::create(['admin_id' => $this->admin->id, 'agence_id' => $this->admin->agence_id, 'action' => 'COLIS_CREE', 'cible_type' => 'COLIS', 'cible_code' => 'FL-1111-CMR', 'date' => now()->subHour()]);
    JournalAction::create(['admin_id' => $this->admin->id, 'agence_id' => $this->admin->agence_id, 'action' => 'PAIEMENT_VALIDE', 'cible_type' => 'PREUVE', 'cible_code' => 'PP-999', 'date' => now()]);

    $this->actingAs($this->superAdmin, 'admin')->get("/admin/admins/{$this->admin->id}/journal")
        ->assertInertia(fn ($page) => $page->component('admin/JournalAdmin')
            ->where('admin.email', $this->admin->email)
            ->has('actions', 2)
            ->where('actions.0.action', 'PAIEMENT_VALIDE')
            ->where('actions.1.cibleCode', 'FL-1111-CMR'));
});

test('un admin simple n’a accès à aucune de ces actions', function () {
    $this->actingAs($this->admin, 'admin')->post("/admin/admins/{$this->superAdmin->id}/role", ['superAdmin' => false])
        ->assertRedirect('/admin');
    $this->actingAs($this->admin, 'admin')->get("/admin/admins/{$this->superAdmin->id}/journal")
        ->assertRedirect('/admin');
    expect($this->superAdmin->fresh()->super_admin)->toBeTrue();
});
