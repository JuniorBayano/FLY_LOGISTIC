<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Client;
use App\Services\CompteursAdmin;
use App\Services\ParametresService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Vue Blade chargée à la première visite.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Données partagées par toutes les pages.
     *
     * - auth.utilisateur : personne connectée (admin ou client), même forme que l'ancien GET /api/auth/moi, sinon null
     * - configuration : réglages publics (tarifs, paiement, adresses Chine, agences), même forme que l'ancien GET /api/public/configuration
     * - parametres : paramètres de la route (ex. code du colis), lus par useParams()
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'utilisateur' => fn (): ?array => $this->utilisateur(),
            ],
            'configuration' => fn (): ?array => app(ParametresService::class)->configurationPublique(),
            // Pastilles du menu et cartes du tableau de bord : seulement pour un admin connecté
            'compteurs' => fn (): ?array => $request->user('admin') ? app(CompteursAdmin::class)->calculer() : null,
            'parametres' => fn (): array => $request->route()?->parameters() ?? [],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function utilisateur(): ?array
    {
        $admin = Auth::guard('admin')->user();
        if ($admin instanceof Admin) {
            return $admin->loadMissing('agence')->versUtilisateur();
        }

        $client = Auth::guard('client')->user();
        if ($client instanceof Client) {
            return $client->loadMissing('agencePreferee')->versUtilisateur();
        }

        return null;
    }
}
