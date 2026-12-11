<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConnexionRequest;
use App\Models\Admin;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConnexionController extends Controller
{
    /**
     * Connexion unique : le type de compte décide de l'espace d'arrivée.
     * La page demandée avant la connexion est rouverte si elle est dans le bon espace.
     */
    public function store(ConnexionRequest $request, AuthService $auth): RedirectResponse
    {
        $compte = $auth->verifier($request->string('identifiant')->toString(), $request->string('motDePasse')->toString());
        $estAdmin = $compte instanceof Admin;

        Auth::guard($estAdmin ? 'client' : 'admin')->logout();
        Auth::guard($estAdmin ? 'admin' : 'client')->login($compte);
        $request->session()->regenerate();

        if ($estAdmin) {
            $compte->update(['derniere_connexion' => now()]);
        }

        $accueil = $estAdmin ? '/admin' : '/mes-colis';
        $depuis = $request->session()->pull('url.intended');
        $chemin = $depuis ? (parse_url($depuis, PHP_URL_PATH) ?? '/') : null;
        $memeEspace = $chemin !== null && (str_starts_with($chemin, '/admin') === $estAdmin);

        return redirect($memeEspace ? $depuis : $accueil);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    }
}
