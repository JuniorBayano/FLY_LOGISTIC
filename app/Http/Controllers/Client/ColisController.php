<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Colis;
use App\Services\ColisService;
use App\Services\FactureService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Colis du client connecté : liste, détail, facture PDF.
 */
class ColisController extends Controller
{
    public function index(Request $request, ColisService $colis): InertiaResponse
    {
        return Inertia::render('client/MesColis', ['colis' => $colis->mesColis(self::client($request))]);
    }

    /**
     * Le colis d'un autre client est « introuvable » (colis = null).
     */
    public function show(Request $request, string $code, ColisService $colis): InertiaResponse
    {
        return Inertia::render('client/DetailColis', ['colis' => $colis->unColis(self::client($request), $code)]);
    }

    public function facture(Request $request, string $code, FactureService $factures): Response
    {
        $colis = Colis::where('code', $code)->where('client_id', self::client($request)->id)->firstOrFail();

        return $factures->reponse($colis);
    }

    private static function client(Request $request): Client
    {
        /** @var Client */
        return $request->user('client');
    }
}
