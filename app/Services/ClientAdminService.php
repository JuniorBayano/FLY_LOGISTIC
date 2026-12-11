<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Agence;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Parametres;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Annuaire des clients côté admin. Un admin peut créer une fiche client,
 * mais ne peut jamais modifier un client existant (seul le client modifie son profil). Reprise de ClientAdminService.java.
 */
class ClientAdminService
{
    public function __construct(private JournalService $journal) {}

    /**
     * Tous les clients, du plus récent au plus ancien, avec leur situation.
     *
     * @return list<array<string, mixed>>
     */
    public function lister(): array
    {
        $parametres = Parametres::charger();
        $maintenant = now();
        $actifsParClient = Colis::where('statut', '!=', 'RETIRE')->latest('cree_le')->latest('id')->get()->groupBy('client_id');
        $totalParClient = Colis::selectRaw('client_id, count(*) as total')->groupBy('client_id')->pluck('total', 'client_id');

        return Client::with('agencePreferee')->latest('cree_le')->latest('id')->get()
            ->map(fn (Client $client): array => $this->situation(
                $client,
                $actifsParClient->get($client->id, collect()),
                (int) $totalParClient->get($client->id, 0),
                $parametres,
                $maintenant,
            ))
            ->values()->all();
    }

    /**
     * Un client et sa situation : solde = fret des colis à payer (ou preuve refusée) + frais de stockage.
     *
     * @param  Collection<int, Colis>  $actifs  colis pas encore retirés
     * @return array<string, mixed>
     */
    public function situation(Client $client, Collection $actifs, int $total, Parametres $parametres, CarbonInterface $maintenant): array
    {
        $stockage = $actifs->sum(fn (Colis $colis): int => Stockage::frais($colis, $parametres, $maintenant));
        $fretDu = $actifs->filter(fn (Colis $colis): bool => $colis->resteAPayer())->sum('montant');

        return array_filter([
            'code' => $client->code,
            'nom' => $client->nom,
            'telephone' => $client->telephone,
            'email' => $client->email,
            'ville' => $client->ville,
            'quartier' => $client->quartier,
            'agence' => $client->agencePreferee?->nom,
            'professionnel' => $client->professionnel,
            'compte' => $client->aUnCompte(),
            'depuis' => $client->cree_le->toIso8601ZuluString(),
            'totalColis' => $total,
            'colisActifs' => $actifs->map(fn (Colis $colis): array => array_filter([
                'code' => $colis->code,
                'description' => $colis->description,
                'fret' => $colis->fret,
                'quantite' => $colis->quantite,
                'unite' => $colis->uniteFacturee(),
                'special' => $colis->special,
                'contenu' => $colis->contenu,
                'statut' => $colis->statut,
                'paiement' => $colis->statut_paiement,
                'montant' => $colis->montant,
                'pretDepuis' => $colis->pret_depuis?->toIso8601ZuluString(),
            ], fn ($valeur) => $valeur !== null))->values()->all(),
            'stockage' => $stockage,
            'solde' => $fretDu + $stockage,
            'preuveEnvoyee' => $actifs->contains(fn (Colis $colis): bool => $colis->statut_paiement === 'PREUVE_ENVOYEE'),
        ], fn ($valeur) => $valeur !== null);
    }

    /**
     * Fiche créée par un admin : sans mot de passe. Le client la retrouvera en s'inscrivant avec ce numéro.
     *
     * @param  array{nom: string, telephone: string, email?: string|null, ville: string, agenceId: int, professionnel?: bool|null}  $donnees
     * @return array<string, mixed>
     */
    public function creer(array $donnees, Admin $auteur): array
    {
        $client = $this->creerFiche(
            $donnees['nom'], $donnees['telephone'], $donnees['email'] ?? null, $donnees['ville'],
            ProfilService::agenceDeRetrait((int) $donnees['agenceId']), (bool) ($donnees['professionnel'] ?? false), $auteur,
        );

        return $this->situation($client, collect(), 0, Parametres::charger(), now());
    }

    /**
     * Crée une fiche client (contrôles + journal). Aussi utilisé par « Nouvelle expédition ».
     *
     * @param  string  $prefixeChamp  préfixe des noms de champs dans les erreurs (ex. « nouveauClient. »)
     *
     * @throws ValidationException sur « telephone » ou « email »
     */
    public function creerFiche(string $nom, string $saisieTelephone, ?string $saisieEmail, string $ville, Agence $agence,
        bool $professionnel, Admin $auteur, string $prefixeChamp = ''): Client
    {
        $telephone = Telephones::normaliser($saisieTelephone);
        if (strlen($telephone) !== 9) {
            throw ValidationException::withMessages([$prefixeChamp.'telephone' => 'Entrez les 9 chiffres du numéro.']);
        }
        $existant = Client::where('telephone', $telephone)->first();
        if ($existant) {
            throw ValidationException::withMessages([
                $prefixeChamp.'telephone' => "Ce numéro appartient déjà à {$existant->nom} ({$existant->code}).",
            ]);
        }
        $email = $saisieEmail === null || trim($saisieEmail) === '' ? null : mb_strtolower(trim($saisieEmail));
        if ($email !== null && Client::where('email', $email)->exists()) {
            throw ValidationException::withMessages([$prefixeChamp.'email' => 'Cet email appartient déjà à un client.']);
        }

        return DB::transaction(function () use ($nom, $telephone, $email, $ville, $agence, $professionnel, $auteur): Client {
            $client = Client::create([
                'code' => Compteurs::codeClient(),
                'nom' => trim($nom),
                'telephone' => $telephone,
                'email' => $email,
                'ville' => trim($ville),
                'agence_preferee_id' => $agence->id,
                'professionnel' => $professionnel,
                'cree_par_admin_id' => $auteur->id,
            ]);
            $this->journal->noter($auteur, 'CLIENT_CREE', 'CLIENT', $client->code,
                ['nom' => $client->nom, 'telephone' => $telephone, 'agence' => $agence->nom]);

            return $client->refresh();
        });
    }
}
