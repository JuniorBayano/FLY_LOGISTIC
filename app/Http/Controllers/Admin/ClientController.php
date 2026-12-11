<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NouveauClientRequest;
use App\Models\Admin;
use App\Services\ClientAdminService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Annuaire des clients : un admin peut créer une fiche, jamais modifier un client existant.
 */
class ClientController extends Controller
{
    public function index(ClientAdminService $annuaire): Response
    {
        return Inertia::render('admin/Clients', ['clients' => $annuaire->lister()]);
    }

    /**
     * Fiche sans mot de passe : le client la retrouvera en s'inscrivant avec ce numéro.
     */
    public function store(NouveauClientRequest $request, ClientAdminService $annuaire): RedirectResponse
    {
        /** @var Admin $auteur */
        $auteur = $request->user('admin');

        return Inertia::flash('resultat', $annuaire->creer($request->validated(), $auteur))->back();
    }
}
