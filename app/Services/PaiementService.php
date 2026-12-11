<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Colis;
use App\Models\PreuvePaiement;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Paiement v1 : le client paie par Orange Money / MTN MoMo et envoie la capture + le code de transaction ;
 * un admin lit la capture puis valide ou refuse avec un motif. Un code de transaction ne valide qu'une preuve.
 */
class PaiementService
{
    public function __construct(private FichierService $fichiers, private JournalService $journal) {}

    /**
     * Preuve envoyée par le client pour le fret d'un de ses colis : le colis passe à « preuve envoyée ».
     *
     * @param  array{operateur: string, reference: string, payeur: string}  $donnees
     *
     * @throws ValidationException
     */
    public function envoyer(Client $client, string $codeColis, array $donnees, UploadedFile $capture): PreuvePaiement
    {
        $colis = Colis::where('code', $codeColis)->where('client_id', $client->id)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if (! $colis->resteAPayer()) {
            throw ValidationException::withMessages(['general' => $colis->statut_paiement === 'PAYE'
                ? 'Ce colis est déjà payé.'
                : 'Votre preuve de paiement est déjà en cours de vérification.']);
        }
        $payeur = Telephones::normaliser($donnees['payeur']);
        if (strlen($payeur) !== 9) {
            throw ValidationException::withMessages(['payeur' => 'Entrez les 9 chiffres du numéro.']);
        }

        return DB::transaction(function () use ($client, $colis, $donnees, $payeur, $capture): PreuvePaiement {
            $preuve = PreuvePaiement::create([
                'code' => sprintf('PP-%03d', Compteurs::suivant('PREUVE')),
                'colis_id' => $colis->id,
                'client_id' => $client->id,
                'objet' => 'FRET',
                'operateur' => $donnees['operateur'],
                'reference' => mb_strtoupper(preg_replace('/\s+/u', '', $donnees['reference'])),
                'numero_payeur' => $payeur,
                'montant_attendu' => $colis->montant,
                'fichier_id' => $this->fichiers->enregistrer($capture, 'preuves')->id,
                'statut' => 'EN_ATTENTE',
                'envoye_le' => now(),
            ]);
            $colis->update(['statut_paiement' => 'PREUVE_ENVOYEE', 'modifie_le' => now()]);

            return $preuve;
        });
    }

    /**
     * Preuves à vérifier, la plus ancienne en premier (file d'attente de l'écran « Validation des paiements »).
     *
     * @return list<array<string, mixed>>
     */
    public function enAttente(): array
    {
        return PreuvePaiement::with(['colis.agenceRetrait', 'client', 'fichier'])->where('statut', 'EN_ATTENTE')
            ->oldest('envoye_le')->oldest('id')->get()
            ->map(fn (PreuvePaiement $preuve): array => $this->versAdmin($preuve))->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function versAdmin(PreuvePaiement $preuve): array
    {
        $colis = $preuve->colis;
        $doublon = $preuve->doublon();

        return array_filter([
            'id' => $preuve->code,
            'colis' => $colis->code,
            'statut' => $preuve->statut,
            'envoyeLe' => $preuve->envoye_le->toIso8601ZuluString(),
            'client' => ['nom' => $preuve->client->nom, 'phone' => $preuve->client->telephone],
            'montantAttendu' => $preuve->montant_attendu,
            'motif' => $preuve->motif_refus,
            // Ce que le client a saisi ; montant, destinataire et date se lisent sur l'image
            'capture' => [
                'operateur' => $preuve->operateur,
                'payeur' => $preuve->numero_payeur,
                'reference' => $preuve->reference,
                'fichier' => $preuve->fichier->nom_origine,
                'taille' => $preuve->fichier->tailleLisible(),
                'url' => route('admin.preuves.capture', $preuve->code),
            ],
            'doublon' => $doublon ? ['colis' => $doublon->colis->code, 'date' => ($doublon->traite_le ?? $doublon->envoye_le)->format('d/m')] : null,
            // Colis concerné, pour le statut affiché et les messages WhatsApp
            'colisInfo' => [
                'code' => $colis->code,
                'statut' => $colis->statut,
                'montant' => $colis->montant,
                'agence' => $colis->agenceRetrait->nom,
                'client' => ['nom' => $preuve->client->nom, 'phone' => $preuve->client->telephone],
            ],
        ], fn ($valeur) => $valeur !== null);
    }

    /**
     * Le paiement est validé : le colis est payé, le code de transaction ne pourra plus resservir.
     *
     * @throws ValidationException
     */
    public function valider(string $code, Admin $auteur): PreuvePaiement
    {
        $preuve = $this->aTraiter($code);
        $doublon = $preuve->doublon();
        if ($doublon) {
            throw ValidationException::withMessages(['general' => "Ce code de transaction a déjà validé le colis {$doublon->colis->code}. Refusez la preuve avec le motif adapté."]);
        }

        try {
            DB::transaction(function () use ($preuve, $auteur): void {
                $preuve->update(['statut' => 'VALIDEE', 'traite_par_admin_id' => $auteur->id, 'traite_le' => now()]);
                $preuve->colis->update(['statut_paiement' => 'PAYE', 'modifie_le' => now()]);
                $this->journal->noter($auteur, 'PAIEMENT_VALIDE', 'COLIS', $preuve->colis->code,
                    ['preuve' => $preuve->code, 'operateur' => $preuve->operateur, 'reference' => $preuve->reference, 'montant' => $preuve->montant_attendu]);
            });
        } catch (QueryException) {
            // Index unique : un autre admin vient de valider le même code de transaction
            throw ValidationException::withMessages(['general' => 'Ce code de transaction vient d’être validé pour un autre colis.']);
        }

        return $preuve;
    }

    /**
     * La preuve est refusée avec un motif envoyé au client : il pourra en envoyer une nouvelle.
     *
     * @throws ValidationException
     */
    public function refuser(string $code, string $motif, Admin $auteur): PreuvePaiement
    {
        $preuve = $this->aTraiter($code);

        DB::transaction(function () use ($preuve, $motif, $auteur): void {
            $preuve->update(['statut' => 'REFUSEE', 'motif_refus' => trim($motif), 'traite_par_admin_id' => $auteur->id, 'traite_le' => now()]);
            $preuve->colis->update(['statut_paiement' => 'REFUSE', 'modifie_le' => now()]);
            $this->journal->noter($auteur, 'PAIEMENT_REFUSE', 'COLIS', $preuve->colis->code,
                ['preuve' => $preuve->code, 'motif' => trim($motif)]);
        });

        return $preuve;
    }

    /**
     * @throws ValidationException
     */
    private function aTraiter(string $code): PreuvePaiement
    {
        $preuve = PreuvePaiement::with('colis')->where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Preuve introuvable.']);
        if ($preuve->statut !== 'EN_ATTENTE') {
            throw ValidationException::withMessages(['general' => 'Cette preuve a déjà été traitée.']);
        }

        return $preuve;
    }
}
