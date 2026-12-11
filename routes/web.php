<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AnnonceController as AnnonceAdminController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ColisController as ColisAdminController;
use App\Http\Controllers\Admin\GuichetController;
use App\Http\Controllers\Admin\LitigeController as LitigeAdminController;
use App\Http\Controllers\Admin\PaiementController as PaiementAdminController;
use App\Http\Controllers\Admin\ParametresController;
use App\Http\Controllers\Auth\ConnexionController;
use App\Http\Controllers\Auth\InscriptionController;
use App\Http\Controllers\Auth\MotDePasseOublieController;
use App\Http\Controllers\Auth\ReinitialisationController;
use App\Http\Controllers\Client\AnnonceController;
use App\Http\Controllers\Client\ColisController;
use App\Http\Controllers\Client\LitigeController;
use App\Http\Controllers\Client\PaiementController;
use App\Http\Controllers\Client\ProfilController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/connexion');

// Authentification (pages ouvertes seulement si on n'est pas connecté)
Route::middleware('guest:client,admin')->group(function () {
    Route::inertia('/connexion', 'Connexion')->name('connexion');
    Route::post('/connexion', [ConnexionController::class, 'store'])->middleware('throttle:10,1');

    Route::inertia('/inscription', 'Inscription')->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store'])->middleware('throttle:10,1');

    Route::inertia('/mot-de-passe-oublie', 'MotDePasseOublie')->name('mot-de-passe-oublie');
    Route::post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'store'])->middleware('throttle:10,1');
});

// Ouvert même connecté : le lien reçu par email peut être ouvert à tout moment
Route::get('/reinitialiser-mot-de-passe', [ReinitialisationController::class, 'show'])->name('reinitialiser-mot-de-passe');
Route::post('/reinitialiser-mot-de-passe', [ReinitialisationController::class, 'store'])->middleware('throttle:10,1');

Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->name('deconnexion');

// Espace client
Route::middleware('auth:client')->group(function () {
    Route::get('/mes-colis', [ColisController::class, 'index'])->name('client.colis');
    Route::get('/colis/{code}', [ColisController::class, 'show'])->name('client.colis.show');
    Route::get('/colis/{code}/facture', [ColisController::class, 'facture'])->name('client.colis.facture');
    Route::get('/colis/{code}/payer', [PaiementController::class, 'create'])->name('client.colis.payer');
    Route::post('/colis/{code}/preuves', [PaiementController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/colis/{code}/probleme', [LitigeController::class, 'create'])->name('client.colis.probleme');
    Route::post('/colis/{code}/litiges', [LitigeController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/annoncer', [AnnonceController::class, 'index'])->name('client.annonces');
    Route::post('/annonces', [AnnonceController::class, 'store']);
    Route::post('/annonces/{code}/annuler', [AnnonceController::class, 'annuler']);

    Route::inertia('/adresse-chine', 'client/AdresseChine')->name('client.adresse-chine');
    Route::inertia('/aide', 'client/Aide')->name('client.aide');
    Route::inertia('/profil', 'client/Profil')->name('client.profil');
    Route::put('/profil', [ProfilController::class, 'update']);
    Route::put('/profil/mot-de-passe', [ProfilController::class, 'motDePasse']);
});

// Portail admin
Route::middleware(['auth:admin', 'admin.actif'])->prefix('admin')->group(function () {
    Route::get('/', [ColisAdminController::class, 'index'])->name('admin.tableau-de-bord');
    Route::post('/colis', [ColisAdminController::class, 'store']);
    Route::get('/colis/{code}', [ColisAdminController::class, 'show'])->name('admin.colis.show');
    Route::patch('/colis/{code}/etape', [ColisAdminController::class, 'etape']);
    Route::get('/colis/{code}/facture', [ColisAdminController::class, 'facture'])->name('admin.colis.facture');
    Route::get('/expeditions/nouvelle', [ColisAdminController::class, 'create'])->name('admin.expeditions.nouvelle');

    Route::get('/annonces', [AnnonceAdminController::class, 'index'])->name('admin.annonces');

    Route::get('/guichet', [GuichetController::class, 'index'])->name('admin.guichet');
    Route::post('/colis/{code}/remise', [GuichetController::class, 'store']);
    Route::post('/colis/{code}/rappels', [GuichetController::class, 'rappel']);
    Route::post('/colis/{code}/litiges', [LitigeAdminController::class, 'store']);

    Route::get('/litiges', [LitigeAdminController::class, 'index'])->name('admin.litiges');
    Route::get('/litiges/{code}/photos/{fichier}', [LitigeAdminController::class, 'photo'])->whereNumber('fichier')->name('admin.litiges.photo');
    Route::post('/litiges/{code}/notes', [LitigeAdminController::class, 'note']);
    Route::post('/litiges/{code}/prise-en-charge', [LitigeAdminController::class, 'prendreEnCharge']);
    Route::post('/litiges/{code}/resolution', [LitigeAdminController::class, 'resoudre']);

    Route::get('/paiements', [PaiementAdminController::class, 'index'])->name('admin.paiements');
    Route::get('/preuves/{code}/capture', [PaiementAdminController::class, 'capture'])->name('admin.preuves.capture');
    Route::post('/preuves/{code}/valider', [PaiementAdminController::class, 'valider']);
    Route::post('/preuves/{code}/refuser', [PaiementAdminController::class, 'refuser']);

    Route::get('/clients', [ClientController::class, 'index'])->name('admin.clients');
    Route::post('/clients', [ClientController::class, 'store']);

    // Réservé aux super admins
    Route::middleware('super.admin')->group(function () {
        Route::get('/parametres', [ParametresController::class, 'edit'])->name('admin.parametres');
        Route::put('/parametres', [ParametresController::class, 'update']);
        Route::patch('/colis/{code}', [ColisAdminController::class, 'corriger']);
        Route::post('/admins', [AdminController::class, 'store']);
        Route::post('/admins/{admin}/role', [AdminController::class, 'role'])->whereNumber('admin');
        Route::post('/admins/{admin}/lien', [AdminController::class, 'lien'])->whereNumber('admin')->middleware('throttle:10,1');
        Route::get('/admins/{admin}/journal', [AdminController::class, 'journal'])->whereNumber('admin')->name('admin.admins.journal');
    });
});
