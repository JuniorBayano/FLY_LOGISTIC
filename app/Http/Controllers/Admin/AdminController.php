<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NouvelAdminRequest;
use App\Http\Requests\Admin\RoleAdminRequest;
use App\Models\Admin;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Comptes administrateurs (super admin) : création, rôle, lien de mot de passe, journal des actions.
 */
class AdminController extends Controller
{
    public function __construct(private AdminService $admins) {}

    /**
     * Crée l'admin ; il reçoit un email d'invitation pour choisir son mot de passe (lien valable 3 jours).
     */
    public function store(NouvelAdminRequest $request): RedirectResponse
    {
        $this->admins->creer($request->validated(), self::auteur($request));

        return back();
    }

    public function role(RoleAdminRequest $request, Admin $admin): RedirectResponse
    {
        $superAdmin = $request->boolean('superAdmin');
        $this->admins->changerRole($admin, $superAdmin, self::auteur($request));

        return Inertia::flash('resultat', ['id' => $admin->id, 'superAdmin' => $superAdmin])->back();
    }

    public function lien(Request $request, Admin $admin): RedirectResponse
    {
        $type = $this->admins->envoyerLien($admin, self::auteur($request));

        return Inertia::flash('resultat', ['id' => $admin->id, 'type' => $type, 'email' => $admin->email])->back();
    }

    public function journal(Admin $admin): Response
    {
        return Inertia::render('admin/JournalAdmin', $this->admins->journal($admin));
    }

    private static function auteur(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
