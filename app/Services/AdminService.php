<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Agence;
use App\Models\JournalAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Comptes administrateurs (réservé aux super admins). Reprise de AdminService.java.
 */
class AdminService
{
    public function __construct(
        private JournalService $journal,
        private MotDePasseService $motsDePasse,
    ) {}

    /**
     * Crée le compte et envoie l'invitation par email.
     * Le mot de passe initial est aléatoire et connu de personne : l'admin choisit le sien via le lien reçu.
     *
     * @param  array{nom: string, email: string, agenceId: int, superAdmin?: bool|null}  $donnees
     *
     * @throws ValidationException sur « email » ou « agenceId »
     */
    public function creer(array $donnees, Admin $auteur): Admin
    {
        $email = mb_strtolower(trim($donnees['email']));

        if (Admin::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Un administrateur utilise déjà cet email.']);
        }

        $agence = Agence::where('actif', true)->find($donnees['agenceId'])
            ?? throw ValidationException::withMessages(['agenceId' => 'Choisissez une agence active.']);

        return DB::transaction(function () use ($donnees, $email, $agence, $auteur): Admin {
            $admin = Admin::create([
                'nom' => trim($donnees['nom']),
                'email' => $email,
                'agence_id' => $agence->id,
                'super_admin' => (bool) ($donnees['superAdmin'] ?? false),
                'mot_de_passe_hash' => Hash::make(Str::random(32)),
                'cree_le' => now(),
            ]);

            $this->journal->noter($auteur, 'ADMIN_CREE', 'ADMIN', $email, [
                'nom' => $admin->nom, 'agence' => $agence->nom, 'superAdmin' => $admin->super_admin,
            ]);
            $this->motsDePasse->inviterAdmin($admin, $auteur->nom);

            return $admin;
        });
    }

    /**
     * Donne ou retire le rôle de super admin. On ne change pas son propre rôle,
     * et il reste toujours au moins un super admin actif.
     *
     * @throws ValidationException
     */
    public function changerRole(Admin $cible, bool $superAdmin, Admin $auteur): void
    {
        if ($cible->is($auteur)) {
            throw ValidationException::withMessages(['general' => 'Vous ne pouvez pas changer votre propre rôle.']);
        }
        if ($cible->super_admin === $superAdmin) {
            return;
        }
        if ($superAdmin && ! $cible->actif) {
            throw ValidationException::withMessages(['general' => 'Réactivez d’abord ce compte.']);
        }

        DB::transaction(function () use ($cible, $superAdmin, $auteur): void {
            $cible->update(['super_admin' => $superAdmin]);
            if (! Admin::where('actif', true)->where('super_admin', true)->exists()) {
                throw ValidationException::withMessages(['general' => 'Gardez au moins un super administrateur actif.']);
            }
            $this->journal->noter($auteur, $superAdmin ? 'ADMIN_PROMU' : 'ADMIN_RETROGRADE', 'ADMIN', $cible->email, ['nom' => $cible->nom]);
        });
    }

    /**
     * Renvoie l'invitation (admin jamais connecté) ou un lien pour choisir un nouveau mot de passe.
     *
     * @return 'INVITATION'|'REINITIALISATION'
     *
     * @throws ValidationException
     */
    public function envoyerLien(Admin $cible, Admin $auteur): string
    {
        if (! $cible->actif) {
            throw ValidationException::withMessages(['general' => 'Réactivez d’abord ce compte.']);
        }

        $type = $this->motsDePasse->envoyerLienAdmin($cible, $auteur->nom);
        $this->journal->noter($auteur, 'ADMIN_LIEN_ENVOYE', 'ADMIN', $cible->email, ['type' => $type]);

        return $type;
    }

    /**
     * Journal des actions d'un admin, la plus récente en haut (500 au plus).
     *
     * @return array{admin: array<string, mixed>, actions: list<array<string, mixed>>}
     */
    public function journal(Admin $cible): array
    {
        $agences = Agence::pluck('nom', 'id');

        return [
            'admin' => [
                ...ParametresService::resumeAdmin($cible->load('agence')),
                'derniereConnexion' => $cible->derniere_connexion?->toIso8601ZuluString(),
                'creeLe' => $cible->cree_le?->toIso8601ZuluString(),
            ],
            'actions' => JournalAction::where('admin_id', $cible->id)->latest('date')->latest('id')->limit(500)->get()
                ->map(fn (JournalAction $action): array => [
                    'id' => $action->id,
                    'date' => $action->date->toIso8601ZuluString(),
                    'action' => $action->action,
                    'cibleType' => $action->cible_type,
                    'cibleCode' => $action->cible_code,
                    'agence' => $agences[$action->agence_id] ?? null,
                    'details' => $action->details,
                ])->all(),
        ];
    }
}
