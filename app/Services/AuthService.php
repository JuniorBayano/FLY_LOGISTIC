<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Connexion et inscription (reprise de AuthService.java).
 * Les erreurs sont renvoyées sous le champ concerné (ValidationException).
 */
class AuthService
{
    /** Même message que le compte existe ou non : on ne révèle pas quels numéros / emails sont inscrits. */
    public const IDENTIFIANTS_INCORRECTS = 'Identifiant ou mot de passe incorrect.';

    public const COMPTE_DESACTIVE = 'Ce compte administrateur est désactivé. Contactez un super administrateur.';

    /** Échecs permis sur un même identifiant, quelle que soit l'adresse IP, avant le blocage */
    public const ESSAIS_PAR_COMPTE = 5;

    public const BLOCAGE_SECONDES = 15 * 60;

    /**
     * Un identifiant contenant « @ » est l'email d'un admin ; sinon c'est le numéro WhatsApp d'un client.
     *
     * @throws ValidationException sur « identifiant »
     */
    public function verifier(string $identifiant, string $motDePasse): Admin|Client
    {
        $cle = self::cleEssais($identifiant);
        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_PAR_COMPTE)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($cle) / 60));
            throw ValidationException::withMessages(['identifiant' => "Trop d’essais pour ce compte. Réessayez dans {$minutes} minute".($minutes > 1 ? 's' : '').' ou utilisez « Mot de passe oublié ».']);
        }

        try {
            $compte = $this->compteVerifie($identifiant, $motDePasse);
        } catch (ValidationException $erreur) {
            RateLimiter::hit($cle, self::BLOCAGE_SECONDES);

            throw $erreur;
        }
        RateLimiter::clear($cle);

        return $compte;
    }

    /** Même clé pour « 699 41 21 88 » et « 699412188 », ou pour un email en majuscules */
    private static function cleEssais(string $identifiant): string
    {
        $normalise = str_contains($identifiant, '@') ? mb_strtolower(trim($identifiant)) : Telephones::normaliser($identifiant);

        return 'connexion:'.sha1($normalise);
    }

    /**
     * @throws ValidationException sur « identifiant »
     */
    private function compteVerifie(string $identifiant, string $motDePasse): Admin|Client
    {
        if (str_contains($identifiant, '@')) {
            $admin = $this->comparer(Admin::where('email', mb_strtolower(trim($identifiant)))->first(), $motDePasse);

            if (! $admin->actif) {
                throw ValidationException::withMessages(['identifiant' => self::COMPTE_DESACTIVE]);
            }

            return $admin;
        }

        $client = Client::where('telephone', Telephones::normaliser($identifiant))->whereNotNull('mot_de_passe_hash')->first();

        return $this->comparer($client, $motDePasse);
    }

    /**
     * Numéro inconnu : nouvelle fiche. Numéro déjà enregistré par un admin (fiche sans mot de passe) :
     * on complète cette fiche, le client garde son code et retrouve ses colis.
     *
     * @param  array{nom: string, telephone: string, email: string, ville: string, motDePasse: string}  $donnees
     *
     * @throws ValidationException sur « telephone » ou « email »
     */
    public function inscrire(array $donnees): Client
    {
        $telephone = Telephones::normaliser($donnees['telephone']);
        if (strlen($telephone) !== 9) {
            throw ValidationException::withMessages(['telephone' => 'Entrez les 9 chiffres de votre numéro.']);
        }

        $email = mb_strtolower(trim($donnees['email']));

        return DB::transaction(function () use ($donnees, $telephone, $email): Client {
            $client = Client::where('telephone', $telephone)->lockForUpdate()->first();

            if ($client?->aUnCompte()) {
                throw ValidationException::withMessages([
                    'telephone' => 'Ce numéro a déjà un compte. Connectez-vous ou utilisez « Mot de passe oublié ».',
                ]);
            }

            if (Client::where('email', $email)->when($client, fn ($requete) => $requete->whereKeyNot($client->id))->exists()) {
                throw ValidationException::withMessages(['email' => 'Cet email est déjà utilisé par un autre compte.']);
            }

            $client ??= new Client(['code' => Compteurs::codeClient(), 'telephone' => $telephone, 'cree_le' => now()]);
            $client->fill([
                'nom' => trim($donnees['nom']),
                'email' => $email,
                'ville' => trim($donnees['ville']),
                'mot_de_passe_hash' => Hash::make($donnees['motDePasse']),
                'inscrit_le' => now(),
            ])->save();

            return $client;
        });
    }

    /**
     * Compte absent : on vérifie quand même un hash factice, pour que le temps de réponse ne trahisse rien.
     *
     * @template T of Admin|Client
     *
     * @param  T|null  $compte
     * @return T
     */
    private function comparer(Admin|Client|null $compte, string $motDePasse): Admin|Client
    {
        $hashAttendu = $compte?->mot_de_passe_hash ?? Hash::make('compte-inexistant');

        if (! Hash::check($motDePasse, $hashAttendu) || $compte === null) {
            throw ValidationException::withMessages(['identifiant' => self::IDENTIFIANTS_INCORRECTS]);
        }

        return $compte;
    }
}
