<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Client;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Profil du client connecté : lui seul peut modifier ses informations.
 * Le numéro WhatsApp ne change pas : c'est son identifiant de connexion. Reprise de ProfilService.java.
 */
class ProfilService
{
    /**
     * @param  array{nom: string, email: string, ville: string, agenceId: int}  $donnees
     *
     * @throws ValidationException sur « email » ou « agenceId »
     */
    public function modifier(Client $client, array $donnees): void
    {
        $email = mb_strtolower(trim($donnees['email']));

        if (Client::where('email', $email)->whereKeyNot($client->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Cet email est déjà utilisé par un autre compte.']);
        }

        $client->update([
            'nom' => trim($donnees['nom']),
            'email' => $email,
            'ville' => trim($donnees['ville']),
            'agence_preferee_id' => self::agenceDeRetrait($donnees['agenceId'])->id,
        ]);
    }

    /**
     * @throws ValidationException sur « actuel » ou « nouveau »
     */
    public function changerMotDePasse(Client $client, string $actuel, string $nouveau): void
    {
        if (! Hash::check($actuel, (string) $client->mot_de_passe_hash)) {
            throw ValidationException::withMessages(['actuel' => 'Mot de passe actuel incorrect.']);
        }
        if ($actuel === $nouveau) {
            throw ValidationException::withMessages(['nouveau' => 'Choisissez un mot de passe différent de l’actuel.']);
        }

        $client->update(['mot_de_passe_hash' => Hash::make($nouveau)]);
    }

    /**
     * Une agence où un client peut retirer ses colis : active et au Cameroun.
     *
     * @throws ValidationException sur « agenceId »
     */
    public static function agenceDeRetrait(int $agenceId): Agence
    {
        return Agence::where('actif', true)->where('pays', 'CAMEROUN')->find($agenceId)
            ?? throw ValidationException::withMessages(['agenceId' => 'Choisissez une agence de retrait ouverte.']);
    }
}
