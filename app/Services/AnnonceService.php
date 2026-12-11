<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\Client;
use Illuminate\Validation\ValidationException;

/**
 * Annonces de colis : le client prévient qu'un fournisseur lui envoie un colis en Chine.
 * L'agent en Chine s'en sert pour reconnaître le carton à l'arrivée. Reprise de AnnonceService.java.
 */
class AnnonceService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function mesAnnonces(Client $client): array
    {
        return Annonce::with(['agenceRetrait', 'colis'])->where('client_id', $client->id)
            ->latest('cree_le')->latest('id')->get()
            ->map(fn (Annonce $annonce): array => $annonce->versClient())->all();
    }

    /**
     * @param  array{fret: string, description: string, cartons: int, fournisseur?: string|null, suivi?: string|null, agenceId: int}  $donnees
     */
    public function annoncer(Client $client, array $donnees): Annonce
    {
        $agence = ProfilService::agenceDeRetrait((int) $donnees['agenceId']);
        $suivi = preg_replace('/\s+/u', '', (string) ($donnees['suivi'] ?? ''));

        return Annonce::create([
            'code' => sprintf('AN-%03d', Compteurs::suivant('ANNONCE')),
            'client_id' => $client->id,
            'fret' => $donnees['fret'],
            'description' => trim($donnees['description']),
            'cartons' => (int) $donnees['cartons'],
            'fournisseur' => self::vide($donnees['fournisseur'] ?? null),
            // Le n° de suivi est comparé à l'étiquette du carton : on le range en majuscules, sans espaces
            'suivi_fournisseur' => $suivi === '' ? null : mb_strtoupper($suivi),
            'agence_retrait_id' => $agence->id,
        ])->refresh();
    }

    /**
     * Le client annule une annonce qui n'a pas encore été reçue en Chine.
     *
     * L'annonce d'un autre client : comme si elle n'existait pas.
     *
     * @throws ValidationException si elle est introuvable, déjà reçue ou annulée
     */
    public function annuler(Client $client, string $code): Annonce
    {
        $annonce = Annonce::where('code', $code)->where('client_id', $client->id)->first()
            ?? throw ValidationException::withMessages(['general' => 'Annonce introuvable.']);
        if ($annonce->statut !== 'EN_ATTENTE') {
            throw ValidationException::withMessages(['general' => $annonce->statut === 'RECU'
                ? "Ce colis a déjà été reçu en Chine : l'annonce ne peut plus être annulée."
                : 'Cette annonce est déjà annulée.']);
        }
        $annonce->update(['statut' => 'ANNULEE', 'annulee_le' => now()]);

        return $annonce;
    }

    /**
     * Toutes les annonces, avec le client (admin).
     *
     * @return list<array<string, mixed>>
     */
    public function toutes(): array
    {
        return Annonce::with(['agenceRetrait', 'colis', 'client'])->latest('cree_le')->latest('id')->get()
            ->map(fn (Annonce $annonce): array => $annonce->versAdmin())->all();
    }

    private static function vide(?string $texte): ?string
    {
        return $texte === null || trim($texte) === '' ? null : trim($texte);
    }
}
