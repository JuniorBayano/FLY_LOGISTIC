<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MotDePasseOublieRequest;
use App\Services\MotDePasseService;
use Illuminate\Http\RedirectResponse;

class MotDePasseOublieController extends Controller
{
    /**
     * Réponse identique que l'email existe ou non. Lien valable 30 minutes, un envoi par minute au plus.
     */
    public function store(MotDePasseOublieRequest $request, MotDePasseService $motsDePasse): RedirectResponse
    {
        $motsDePasse->demanderLien($request->string('email')->toString());

        return back();
    }
}
