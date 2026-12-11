<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefusPreuveRequest;
use App\Models\Admin;
use App\Models\PreuvePaiement;
use App\Services\FichierService;
use App\Services\PaiementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Validation des paiements : l'admin lit la capture, puis valide ou refuse avec un motif.
 * Après une décision, la preuve traitée est renvoyée dans le flash « resultat ».
 */
class PaiementController extends Controller
{
    public function __construct(private PaiementService $paiements) {}

    public function index(): Response
    {
        return Inertia::render('admin/ValiderPaiements', ['preuves' => $this->paiements->enAttente()]);
    }

    /**
     * Image envoyée par le client (disque privé).
     */
    public function capture(string $code, FichierService $fichiers): StreamedResponse
    {
        return $fichiers->afficher(PreuvePaiement::with('fichier')->where('code', $code)->firstOrFail()->fichier);
    }

    public function valider(Request $request, string $code): RedirectResponse
    {
        $preuve = $this->paiements->valider($code, self::admin($request));

        return Inertia::flash('resultat', $this->paiements->versAdmin($preuve->fresh()))->back();
    }

    public function refuser(RefusPreuveRequest $request, string $code): RedirectResponse
    {
        $preuve = $this->paiements->refuser($code, $request->validated('motif'), self::admin($request));

        return Inertia::flash('resultat', $this->paiements->versAdmin($preuve->fresh()))->back();
    }

    private static function admin(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
