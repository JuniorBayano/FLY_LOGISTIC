<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\SignalementRequest;
use App\Models\Client;
use App\Services\ColisService;
use App\Services\LitigeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Signaler un problème » sur un colis : la référence du litige (LT-…) est renvoyée dans le flash « resultat ».
 */
class LitigeController extends Controller
{
    public function create(Request $request, string $code, ColisService $colis): Response
    {
        return Inertia::render('client/SignalerProbleme', ['colis' => $colis->unColis(self::client($request), $code)]);
    }

    public function store(SignalementRequest $request, string $code, LitigeService $litiges): RedirectResponse
    {
        $litige = $litiges->signaler(self::client($request), $code, $request->validated('type'),
            $request->validated('description'), $request->file('photos', []));

        return Inertia::flash('resultat', ['code' => $litige->code])->back();
    }

    private static function client(Request $request): Client
    {
        /** @var Client */
        return $request->user('client');
    }
}
