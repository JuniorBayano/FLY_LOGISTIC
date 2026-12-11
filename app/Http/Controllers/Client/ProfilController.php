<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\MotDePasseRequest;
use App\Http\Requests\Client\ProfilRequest;
use App\Models\Client;
use App\Services\ProfilService;
use Illuminate\Http\RedirectResponse;

/**
 * Profil du client connecté (le nouveau nom s'affiche aussitôt : auth.utilisateur est relu après la redirection).
 */
class ProfilController extends Controller
{
    public function update(ProfilRequest $request, ProfilService $profil): RedirectResponse
    {
        /** @var Client $client */
        $client = $request->user('client');
        $profil->modifier($client, $request->validated());

        return back();
    }

    public function motDePasse(MotDePasseRequest $request, ProfilService $profil): RedirectResponse
    {
        /** @var Client $client */
        $client = $request->user('client');
        $profil->changerMotDePasse($client, $request->string('actuel')->toString(), $request->string('nouveau')->toString());

        return back();
    }
}
