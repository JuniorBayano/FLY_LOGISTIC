<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LitigeGuichetRequest;
use App\Http\Requests\Admin\NoteLitigeRequest;
use App\Http\Requests\Admin\ResolutionLitigeRequest;
use App\Models\Admin;
use App\Models\Litige;
use App\Services\FichierService;
use App\Services\LitigeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Litiges côté admin : liste, ouverture au guichet, notes, prise en charge, résolution.
 * Après une action, le litige à jour est renvoyé dans le flash « resultat ».
 */
class LitigeController extends Controller
{
    public function __construct(private LitigeService $litiges) {}

    public function index(): Response
    {
        return Inertia::render('admin/Litiges', ['litiges' => $this->litiges->tous()]);
    }

    /**
     * Problème constaté au guichet, avant la remise.
     */
    public function store(LitigeGuichetRequest $request, string $code): RedirectResponse
    {
        $litige = $this->litiges->ouvrirAuGuichet($code, $request->validated('type'), $request->validated('description'),
            $request->file('photos', []), self::admin($request));

        return Inertia::flash('resultat', $this->litiges->versAdmin($litige))->back();
    }

    public function note(NoteLitigeRequest $request, string $code): RedirectResponse
    {
        return $this->retour($this->litiges->noter($code, $request->validated('texte'), self::admin($request)));
    }

    public function prendreEnCharge(Request $request, string $code): RedirectResponse
    {
        return $this->retour($this->litiges->prendreEnCharge($code, self::admin($request)));
    }

    public function resoudre(ResolutionLitigeRequest $request, string $code): RedirectResponse
    {
        return $this->retour($this->litiges->resoudre($code, $request->validated(), self::admin($request)));
    }

    /**
     * Photo d'un litige (disque privé).
     */
    public function photo(string $code, int $fichier, FichierService $fichiers): StreamedResponse
    {
        $litige = Litige::where('code', $code)->firstOrFail();

        return $fichiers->afficher($litige->photos()->whereKey($fichier)->firstOrFail());
    }

    private function retour(Litige $litige): RedirectResponse
    {
        return Inertia::flash('resultat', $this->litiges->versAdmin($litige->fresh()))->back();
    }

    private static function admin(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
