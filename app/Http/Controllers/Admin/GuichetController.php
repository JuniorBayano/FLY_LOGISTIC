<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RappelStockageRequest;
use App\Http\Requests\Admin\RemiseRequest;
use App\Models\Admin;
use App\Services\GuichetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Remise au guichet : colis prêts, vérifications, passage à « Retiré ».
 */
class GuichetController extends Controller
{
    public function __construct(private GuichetService $guichet) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/RemiseGuichet', [
            'prets' => $this->guichet->prets(),
            'remis' => $this->guichet->remisAujourdhui(self::admin($request)),
        ]);
    }

    public function store(RemiseRequest $request, string $code): RedirectResponse
    {
        $remise = $this->guichet->remettre($code, $request->validated(), self::admin($request));

        return Inertia::flash('resultat', ['code' => $code, 'frais' => $remise->frais_stockage])->back();
    }

    public function rappel(RappelStockageRequest $request, string $code): RedirectResponse
    {
        $rappel = $this->guichet->rappeler($code, (int) $request->validated('jour'), self::admin($request));

        return Inertia::flash('resultat', ['code' => $code, 'jour' => $rappel->jour])->back();
    }

    private static function admin(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
