<?php

namespace App\Services;

use App\Mail\InvitationAdmin;
use App\Mail\ReinitialisationMotDePasse;
use App\Models\Admin;
use App\Models\Client;
use App\Models\JetonReinitialisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Mot de passe oublié : lien à usage unique envoyé par email, puis choix d'un nouveau mot de passe.
 * Même page pour les clients et les admins : on cherche l'email dans les deux.
 * Sert aussi à l'invitation d'un nouvel admin (lien valable 3 jours).
 */
class MotDePasseService
{
    public const VALIDITE_MINUTES = 30;

    public const VALIDITE_INVITATION_JOURS = 3;

    /** Même délai que le bouton « Renvoyer le lien » de la page */
    public const DELAI_RENVOI_SECONDES = 60;

    public const LIEN_INVALIDE = 'Ce lien n’est plus valable. Demandez un nouveau lien.';

    /** Un compte admin ouvre tout le back-office : mot de passe plus long, avec lettres et chiffres */
    public const MOT_DE_PASSE_ADMIN = 'Pour un compte admin : au moins 10 caractères, avec des lettres et des chiffres.';

    /**
     * Ne dit jamais si l'email existe : rien ne change pour l'appelant.
     * Un admin désactivé ou une fiche client sans compte ne reçoit rien.
     */
    public function demanderLien(string $email): void
    {
        $adresse = mb_strtolower(trim($email));

        $admin = Admin::where('email', $adresse)->where('actif', true)->first();
        if ($admin && ! $this->tropRecent('admin_id', $admin->id)) {
            $jeton = $this->nouveauJeton('admin_id', $admin->id, now()->addMinutes(self::VALIDITE_MINUTES));
            Mail::to($admin->email)->queue(new ReinitialisationMotDePasse($admin->nom, $this->lien($jeton), self::VALIDITE_MINUTES));
        }

        $client = Client::where('email', $adresse)->whereNotNull('mot_de_passe_hash')->first();
        if ($client && ! $this->tropRecent('client_id', $client->id)) {
            $jeton = $this->nouveauJeton('client_id', $client->id, now()->addMinutes(self::VALIDITE_MINUTES));
            Mail::to($client->email)->queue(new ReinitialisationMotDePasse($client->nom, $this->lien($jeton), self::VALIDITE_MINUTES));
        }
    }

    /**
     * Invitation d'un nouvel admin : il choisit lui-même son mot de passe avec le lien reçu.
     */
    public function inviterAdmin(Admin $admin, string $invitePar): void
    {
        $jeton = $this->nouveauJeton('admin_id', $admin->id, now()->addDays(self::VALIDITE_INVITATION_JOURS));

        Mail::to($admin->email)->queue(new InvitationAdmin(
            $admin->nom, $invitePar, $admin->agence->nom, $admin->email, $this->lien($jeton), self::VALIDITE_INVITATION_JOURS,
        ));
    }

    /**
     * Lien envoyé par un super admin : une nouvelle invitation (3 jours) si l'admin ne s'est jamais connecté,
     * sinon un lien de réinitialisation (30 min). Un envoi par minute au plus.
     *
     * @return 'INVITATION'|'REINITIALISATION'
     *
     * @throws ValidationException si un lien vient d'être envoyé
     */
    public function envoyerLienAdmin(Admin $admin, string $envoyePar): string
    {
        if ($this->tropRecent('admin_id', $admin->id)) {
            throw ValidationException::withMessages(['general' => 'Un lien vient d’être envoyé à cet admin. Réessayez dans une minute.']);
        }

        if ($admin->derniere_connexion === null) {
            $this->inviterAdmin($admin, $envoyePar);

            return 'INVITATION';
        }

        $jeton = $this->nouveauJeton('admin_id', $admin->id, now()->addMinutes(self::VALIDITE_MINUTES));
        Mail::to($admin->email)->queue(new ReinitialisationMotDePasse($admin->nom, $this->lien($jeton), self::VALIDITE_MINUTES));

        return 'REINITIALISATION';
    }

    /** Pour afficher « lien invalide » dès l'ouverture de la page */
    public function estValide(?string $jeton): bool
    {
        return $jeton !== null && (bool) $this->trouver($jeton)?->estUtilisable();
    }

    /** Le lien (encore valable) sert-il à un compte admin ? La page demande alors un mot de passe plus solide. */
    public function pourAdmin(?string $jeton): bool
    {
        $trouve = $jeton === null ? null : $this->trouver($jeton);

        return $trouve !== null && $trouve->estUtilisable() && $trouve->admin_id !== null;
    }

    public static function assezSolidePourAdmin(string $motDePasse): bool
    {
        return mb_strlen($motDePasse) >= 10 && preg_match('/\pL/u', $motDePasse) === 1 && preg_match('/\d/', $motDePasse) === 1;
    }

    /**
     * @throws ValidationException si le lien n'est plus valable (erreur sur « jeton »)
     *                             ou si le mot de passe d'un admin est trop faible (erreur sur « motDePasse »)
     */
    public function reinitialiser(string $jeton, string $nouveauMotDePasse): void
    {
        $trouve = $this->trouver($jeton);
        $compte = $trouve?->admin ?? $trouve?->client;

        if (! $compte || ! $trouve->estUtilisable() || ($compte instanceof Admin && ! $compte->actif)) {
            throw ValidationException::withMessages(['jeton' => self::LIEN_INVALIDE]);
        }
        if ($compte instanceof Admin && ! self::assezSolidePourAdmin($nouveauMotDePasse)) {
            throw ValidationException::withMessages(['motDePasse' => self::MOT_DE_PASSE_ADMIN]);
        }

        DB::transaction(function () use ($trouve, $compte, $nouveauMotDePasse): void {
            $compte->update(['mot_de_passe_hash' => Hash::make($nouveauMotDePasse)]);
            $this->annuler($trouve->admin_id ? 'admin_id' : 'client_id', $compte->id);
        });

        Log::info('Mot de passe réinitialisé', $compte instanceof Admin ? ['admin' => $compte->id] : ['client' => $compte->code]);
    }

    private function trouver(string $jeton): ?JetonReinitialisation
    {
        return JetonReinitialisation::with(['admin', 'client'])->where('jeton_hash', self::hacher($jeton))->first();
    }

    /**
     * Un seul lien valable à la fois : les anciens liens non utilisés sont annulés.
     *
     * @param  'admin_id'|'client_id'  $colonne
     */
    private function nouveauJeton(string $colonne, int $id, \DateTimeInterface $expireLe): string
    {
        $jeton = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        DB::transaction(function () use ($colonne, $id, $jeton, $expireLe): void {
            $this->annuler($colonne, $id);
            JetonReinitialisation::create([
                'jeton_hash' => self::hacher($jeton),
                $colonne => $id,
                'cree_le' => now(),
                'expire_le' => $expireLe,
            ]);
        });

        return $jeton;
    }

    /**
     * @param  'admin_id'|'client_id'  $colonne
     */
    private function annuler(string $colonne, int $id): void
    {
        JetonReinitialisation::where($colonne, $id)->whereNull('utilise_le')->update(['utilise_le' => now()]);
    }

    /**
     * Un envoi par minute au plus et par compte.
     *
     * @param  'admin_id'|'client_id'  $colonne
     */
    private function tropRecent(string $colonne, int $id): bool
    {
        $dernier = JetonReinitialisation::where($colonne, $id)->max('cree_le');

        return $dernier !== null && now()->subSeconds(self::DELAI_RENVOI_SECONDES)->lessThan($dernier);
    }

    private function lien(string $jeton): string
    {
        return route('reinitialiser-mot-de-passe', ['jeton' => $jeton]);
    }

    /** Seul le hash SHA-256 du jeton est stocké */
    public static function hacher(string $jeton): string
    {
        return hash('sha256', $jeton);
    }
}
