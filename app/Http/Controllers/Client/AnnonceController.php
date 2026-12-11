<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\NouvelleAnnonceRequest;
use App\Models\Client;
use App\Services\AnnonceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Annonces du client : il prévient qu'un fournisseur lui envoie un colis en Chine.
 * Après une action, l'annonce concernée est renvoyée dans le flash « resultat ».
 */
class AnnonceController extends Controller
{
    public function index(Request $request, AnnonceService $annonces): Response
    {
        return Inertia::render('client/AnnoncerColis', ['annonces' => $annonces->mesAnnonces(self::client($request))]);
    }

    public function store(NouvelleAnnonceRequest $request, AnnonceService $annonces): RedirectResponse
    {
        $annonce = $annonces->annoncer(self::client($request), $request->validated());

        return Inertia::flash('resultat', $annonce->versClient())->back();
    }

    public function annuler(Request $request, string $code, AnnonceService $annonces): RedirectResponse
    {
        $annonce = $annonces->annuler(self::client($request), $code);

        return Inertia::flash('resultat', $annonce->versClient())->back();
    }

    private static function client(Request $request): Client
    {
        /** @var Client */
        return $request->user('client');
    }
}
