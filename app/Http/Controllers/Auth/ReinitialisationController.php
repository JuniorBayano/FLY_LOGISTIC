<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ReinitialisationRequest;
use App\Services\MotDePasseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReinitialisationController extends Controller
{
    /**
     * Page ouverte depuis le lien reçu par email (…/reinitialiser-mot-de-passe?jeton=…).
     * Le serveur dit tout de suite si le lien existe, n'a pas expiré et n'a pas déjà servi.
     */
    public function show(Request $request, MotDePasseService $motsDePasse): Response
    {
        return Inertia::render('ReinitialiserMotDePasse', [
            'valide' => $motsDePasse->estValide($request->query('jeton')),
            'admin' => $motsDePasse->pourAdmin($request->query('jeton')),
        ]);
    }

    public function store(ReinitialisationRequest $request, MotDePasseService $motsDePasse): RedirectResponse
    {
        $motsDePasse->reinitialiser($request->string('jeton')->toString(), $request->string('motDePasse')->toString());

        return back();
    }
}
