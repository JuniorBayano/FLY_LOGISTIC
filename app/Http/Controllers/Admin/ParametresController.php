<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ParametresRequest;
use App\Models\Admin;
use App\Services\ParametresService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Écran Paramètres & Tarifs (super admin).
 */
class ParametresController extends Controller
{
    public function edit(ParametresService $parametres): Response
    {
        return Inertia::render('admin/Parametres', ['parametres' => $parametres->lire()]);
    }

    /**
     * Enregistre tout l'écran en une fois ; la modification est notée dans le journal des actions.
     */
    public function update(ParametresRequest $request, ParametresService $parametres): RedirectResponse
    {
        /** @var Admin $auteur */
        $auteur = $request->user('admin');
        $parametres->enregistrer($request->validated(), $auteur);

        return back();
    }
}
