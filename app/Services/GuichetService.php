<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Colis;
use App\Models\HistoriqueColis;
use App\Models\Parametres;
use App\Models\RappelStockage;
use App\Models\Remise;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Remise au guichet : seul chemin pour passer un colis à « Retiré ».
 * Avant la remise : paiement (si les paramètres l'exigent), frais de stockage encaissés en espèces,
 * cartons comptés, pièce d'identité vérifiée, nom et téléphone du tiers s'il retire à la place du client.
 */
class GuichetService
{
    /** Fuseau des agences : « aujourd'hui » et les heures affichées au guichet */
    private const FUSEAU = 'Africa/Douala';

    public function __construct(private JournalService $journal) {}

    /**
     * Colis prêts au retrait, toutes agences (l'écran filtre sur l'agence de l'admin).
     *
     * @return list<array<string, mixed>>
     */
    public function prets(): array
    {
        $parametres = Parametres::charger();
        $maintenant = now();

        return Colis::with(['client', 'agenceRetrait', 'rappels.admin'])->where('statut', 'PRET_RETRAIT')
            ->oldest('pret_depuis')->oldest('id')->get()
            ->map(fn (Colis $colis): array => array_filter([
                'code' => $colis->code,
                'description' => $colis->description,
                'fret' => $colis->fret,
                'quantite' => $colis->quantite,
                'unite' => $colis->uniteFacturee(),
                'special' => $colis->special,
                'contenu' => $colis->contenu,
                'cartons' => $colis->cartons,
                'client' => [
                    'code' => $colis->client->code,
                    'nom' => $colis->client->nom,
                    'phone' => $colis->client->telephone,
                    'ville' => $colis->client->ville,
                ],
                'paiement' => $colis->statut_paiement,
                'montant' => $colis->montant,
                'agence' => $colis->agenceRetrait->nom,
                'pretDepuis' => $colis->pret_depuis?->toIso8601ZuluString(),
                'rappels' => self::rappelsDus($colis, $parametres, $maintenant),
            ], fn ($valeur) => $valeur !== null))->all();
    }

    /**
     * Rappels arrivés à échéance (jours réglés dans les paramètres, déjà atteints), faits ou non.
     *
     * @return list<array{jour: int, fait: array{par: string, le: string}|null}>
     */
    private static function rappelsDus(Colis $colis, Parametres $parametres, CarbonInterface $maintenant): array
    {
        $joursEnAgence = Stockage::joursEnAgence($colis, $maintenant);
        $faits = $colis->rappels->keyBy('jour');

        return collect($parametres->rappels_stockage)->map(fn ($jour): int => (int) $jour)
            ->filter(fn (int $jour): bool => $jour <= $joursEnAgence)
            ->map(function (int $jour) use ($faits): array {
                /** @var RappelStockage|null $rappel */
                $rappel = $faits->get($jour);

                return [
                    'jour' => $jour,
                    'fait' => $rappel ? ['par' => $rappel->admin->nom, 'le' => $rappel->fait_le->toIso8601ZuluString()] : null,
                ];
            })->values()->all();
    }

    /**
     * Enregistre le rappel WhatsApp fait au client : les autres admins le verront comme fait.
     *
     * @throws ValidationException
     */
    public function rappeler(string $code, int $jour, Admin $auteur): RappelStockage
    {
        $colis = Colis::where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if ($colis->statut !== 'PRET_RETRAIT') {
            throw ValidationException::withMessages(['general' => 'Ce colis n’attend plus à l’agence.']);
        }
        $parametres = Parametres::charger();
        if (! in_array($jour, array_map('intval', $parametres->rappels_stockage), true)) {
            throw ValidationException::withMessages(['general' => "Aucun rappel n’est prévu au jour {$jour}."]);
        }
        if ($jour > Stockage::joursEnAgence($colis, now())) {
            throw ValidationException::withMessages(['general' => "Ce rappel est prévu au jour {$jour} : il est encore trop tôt."]);
        }

        $dejaFait = fn (): ValidationException => ValidationException::withMessages([
            'general' => 'Ce rappel a déjà été fait par '.RappelStockage::with('admin')->where('colis_id', $colis->id)->where('jour', $jour)->first()?->admin->nom.'.',
        ]);
        if (RappelStockage::where('colis_id', $colis->id)->where('jour', $jour)->exists()) {
            throw $dejaFait();
        }

        try {
            return DB::transaction(function () use ($colis, $jour, $auteur): RappelStockage {
                $rappel = RappelStockage::create([
                    'colis_id' => $colis->id,
                    'jour' => $jour,
                    'admin_id' => $auteur->id,
                    'agence_id' => $auteur->agence_id,
                    'fait_le' => now(),
                ]);
                $this->journal->noter($auteur, 'RAPPEL_STOCKAGE', 'COLIS', $colis->code, ['jour' => $jour]);

                return $rappel;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux admins au même moment : le premier gagne
            throw $dejaFait();
        }
    }

    /**
     * Colis remis aujourd'hui dans l'agence de l'admin, le plus récent en haut.
     *
     * @return list<array{code: string, client: string, heure: string, par: string}>
     */
    public function remisAujourdhui(Admin $admin): array
    {
        $debut = now(self::FUSEAU)->startOfDay()->utc();

        return Remise::with(['colis.client', 'admin'])->where('agence_id', $admin->agence_id)->where('date', '>=', $debut)
            ->latest('date')->latest('id')->get()
            ->map(fn (Remise $remise): array => [
                'code' => $remise->colis->code,
                'client' => $remise->par_tiers
                    ? "{$remise->tiers_nom} (pour {$remise->colis->client->nom})"
                    : $remise->colis->client->nom,
                'heure' => $remise->date->timezone(self::FUSEAU)->format('H:i'),
                'par' => $remise->admin->nom,
            ])->all();
    }

    /** Le colis se remet dans son agence de retrait : par un admin de cette agence, ou par un super admin. */
    public static function peutRemettre(Colis $colis, Admin $admin): bool
    {
        return $admin->super_admin || $colis->agence_retrait_id === $admin->agence_id;
    }

    /**
     * @param  array{cartons: bool, pieceIdentite: bool, stockageEncaisse?: bool|null, tiers?: array{nom?: string|null, telephone?: string|null}|null, whatsapp?: bool|null}  $donnees
     *
     * @throws ValidationException
     */
    public function remettre(string $code, array $donnees, Admin $auteur): Remise
    {
        $colis = Colis::with(['agenceRetrait', 'client'])->where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if ($colis->statut === 'RETIRE') {
            throw ValidationException::withMessages(['general' => 'Ce colis a déjà été remis au client.']);
        }
        if ($colis->statut !== 'PRET_RETRAIT') {
            throw ValidationException::withMessages(['general' => 'Ce colis n’est pas encore arrivé à l’agence.']);
        }
        if (! self::peutRemettre($colis, $auteur)) {
            throw ValidationException::withMessages(['general' => "Ce colis se retire à l’agence {$colis->agenceRetrait->nom} : seul un admin de cette agence (ou un super admin) peut le remettre."]);
        }

        $parametres = Parametres::charger();
        if ($colis->statut_paiement !== 'PAYE' && $parametres->bloquer_remise_si_impaye) {
            throw ValidationException::withMessages(['general' => 'Le paiement de ce colis n’est pas encore validé.']);
        }
        // Les frais sont recalculés ici : c'est le serveur qui fait foi
        $maintenant = now();
        $jours = Stockage::joursPayants($colis, $parametres, $maintenant);
        $frais = Stockage::frais($colis, $parametres, $maintenant);
        if ($frais > 0 && ! ($donnees['stockageEncaisse'] ?? false)) {
            throw ValidationException::withMessages(['general' => 'Encaissez les frais de stockage ('.FactureService::fcfa($frais).') avant la remise.']);
        }

        $tiers = $donnees['tiers'] ?? null;
        $tiersTelephone = $tiers ? Telephones::normaliser($tiers['telephone'] ?? '') : null;
        if ($tiers && strlen((string) $tiersTelephone) !== 9) {
            throw ValidationException::withMessages(['tiers.telephone' => 'Entrez les 9 chiffres du numéro du tiers.']);
        }

        return DB::transaction(function () use ($colis, $donnees, $auteur, $jours, $frais, $tiers, $tiersTelephone, $maintenant): Remise {
            $remise = Remise::create([
                'colis_id' => $colis->id,
                'admin_id' => $auteur->id,
                'agence_id' => $auteur->agence_id,
                'date' => $maintenant,
                'jours_stockage' => $jours,
                'frais_stockage' => $frais,
                'stockage_mode' => $frais > 0 ? 'ESPECES' : 'AUCUN',
                'cartons_verifies' => true,
                'piece_identite_verifiee' => true,
                'par_tiers' => $tiers !== null,
                'tiers_nom' => $tiers ? trim($tiers['nom']) : null,
                'tiers_telephone' => $tiersTelephone,
            ]);

            $lieu = 'Agence '.$colis->agenceRetrait->nom;
            $colis->update(['statut' => 'RETIRE', 'position' => $lieu, 'modifie_le' => $maintenant]);
            HistoriqueColis::create([
                'colis_id' => $colis->id,
                'statut' => 'RETIRE',
                'lieu' => $lieu,
                'date' => $maintenant,
                'admin_id' => $auteur->id,
                'agence_id' => $auteur->agence_id,
                'whatsapp_propose' => (bool) ($donnees['whatsapp'] ?? false),
            ]);
            $this->journal->noter($auteur, 'COLIS_REMIS', 'COLIS', $colis->code, array_filter([
                'client' => $colis->client->code,
                'fraisStockage' => $frais > 0 ? $frais : null,
                'tiers' => $tiers ? trim($tiers['nom']) : null,
            ], fn ($valeur) => $valeur !== null));

            return $remise;
        });
    }
}
