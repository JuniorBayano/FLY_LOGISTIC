<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\InscriptionRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class InscriptionController extends Controller
{
    /**
     * Crée le compte (ou complète la fiche créée par un admin) et connecte directement le client.
     */
    public function store(InscriptionRequest $request, AuthService $auth): RedirectResponse
    {
        $client = $auth->inscrire($request->validated());

        Auth::guard('admin')->logout();
        Auth::guard('client')->login($client);
        $request->session()->regenerate();

        return redirect('/mes-colis');
    }
}
