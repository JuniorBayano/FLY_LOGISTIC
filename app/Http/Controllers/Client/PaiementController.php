<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\PreuvePaiementRequest;
use App\Models\Client;
use App\Services\ColisService;
use App\Services\PaiementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Payer mon colis » : numéros Orange Money / MTN MoMo, puis envoi de la preuve.
 */
class PaiementController extends Controller
{
    public function create(Request $request, string $code, ColisService $colis): Response
    {
        return Inertia::render('client/PayerColis', ['colis' => $colis->unColis(self::client($request), $code)]);
    }

    public function store(PreuvePaiementRequest $request, string $code, PaiementService $paiements): RedirectResponse
    {
        $preuve = $paiements->envoyer(self::client($request), $code, [
            'operateur' => $request->validated('operateur'),
            'reference' => $request->validated('transaction'),
            'payeur' => $request->validated('payeur'),
        ], $request->file('fichier'));

        return Inertia::flash('resultat', ['code' => $preuve->code])->back();
    }

    private static function client(Request $request): Client
    {
        /** @var Client */
        return $request->user('client');
    }
}
