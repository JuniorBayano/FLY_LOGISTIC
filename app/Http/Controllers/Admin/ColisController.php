<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangementEtapeRequest;
use App\Http\Requests\Admin\CorrectionColisRequest;
use App\Http\Requests\Admin\NouvelleExpeditionRequest;
use App\Models\Admin;
use App\Models\Colis;
use App\Services\AnnonceService;
use App\Services\ClientAdminService;
use App\Services\ColisService;
use App\Services\FactureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Colis côté admin : tableau de bord, détail, création à la réception en Chine, changement d'étape, facture.
 * Après une action, le colis à jour (avec son historique) est renvoyé dans le flash « resultat ».
 */
class ColisController extends Controller
{
    public function __construct(private ColisService $colis) {}

    public function index(): InertiaResponse
    {
        return Inertia::render('admin/TableauDeBord', ['colis' => $this->colis->listeAdmin()]);
    }

    /**
     * Un code inconnu affiche « Colis introuvable » (colis = null).
     */
    public function show(string $code): InertiaResponse
    {
        $colis = Colis::where('code', $code)->first();

        return Inertia::render('admin/DetailColisAdmin', ['colis' => $colis ? $this->colis->detailAdmin($colis) : null]);
    }

    /**
     * Formulaire « Nouvelle expédition » : il a besoin des clients et des annonces.
     */
    public function create(ClientAdminService $annuaire, AnnonceService $annonces): InertiaResponse
    {
        return Inertia::render('admin/NouvelleExpedition', [
            'clients' => $annuaire->lister(),
            'annonces' => $annonces->toutes(),
        ]);
    }

    public function store(NouvelleExpeditionRequest $request): RedirectResponse
    {
        $colis = $this->colis->creer($request->validated(), self::admin($request));

        return Inertia::flash('resultat', $this->colis->detailAdmin($colis))->back();
    }

    /**
     * La remise au client (RETIRE) se fait depuis la remise au guichet.
     */
    public function etape(ChangementEtapeRequest $request, string $code): RedirectResponse
    {
        $colis = $this->colis->changerEtape($code, $request->validated(), self::admin($request));

        return Inertia::flash('resultat', $this->colis->detailAdmin($colis))->back();
    }

    /**
     * Correction d'une erreur de saisie (super admin, avec motif).
     */
    public function corriger(CorrectionColisRequest $request, string $code): RedirectResponse
    {
        $colis = $this->colis->corriger($code, $request->validated(), self::admin($request));

        return Inertia::flash('resultat', $this->colis->detailAdmin($colis))->back();
    }

    public function facture(string $code, FactureService $factures): Response
    {
        return $factures->reponse(Colis::where('code', $code)->firstOrFail());
    }

    private static function admin(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
