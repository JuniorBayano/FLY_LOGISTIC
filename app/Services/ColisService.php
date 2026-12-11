<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdresseChine;
use App\Models\Agence;
use App\Models\Annonce;
use App\Models\Client;
use App\Models\Colis;
use App\Models\HistoriqueColis;
use App\Models\JournalAction;
use App\Models\Parametres;
use App\Models\PreuvePaiement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Colis : création de l'expédition à la réception en Chine, changements d'étape, lecture admin et client.
 * Chaque action d'admin est tracée dans l'historique du colis et dans le journal. Reprise de ColisService.java.
 */
class ColisService
{
    public function __construct(private ClientAdminService $annuaire, private JournalService $journal) {}

    // ================================================================= création

    /**
     * Client existant (clientCode) ou nouveau (nouveauClient). Le prix est calculé ici
     * (minimum facturé, arrondi à la centaine supérieure). Une annonce liée passe à « Reçue ».
     *
     * @param  array<string, mixed>  $donnees  champs validés de NouvelleExpeditionRequest
     */
    public function creer(array $donnees, Admin $auteur): Colis
    {
        return DB::transaction(function () use ($donnees, $auteur): Colis {
            $agence = ProfilService::agenceDeRetrait((int) $donnees['agenceId']);
            $client = $this->clientDeLExpedition($donnees, $agence, $auteur);
            $annonce = $this->annonceLiee($donnees['annonceCode'] ?? null, $client);

            $special = (bool) ($donnees['special'] ?? false);
            $calcul = $special ? self::calculSpecial($donnees) : self::calculTarifGeneral($donnees);

            $colis = new Colis([
                'code' => $this->nouveauCode(),
                'client_id' => $client->id,
                'annonce_id' => $annonce?->id,
                'description' => trim($donnees['description']),
                'fret' => $donnees['fret'],
                'cartons' => (int) $donnees['cartons'],
                'valeur_declaree' => $donnees['valeurDeclaree'] ?? null,
                'quantite' => $calcul['quantite'],
                'quantite_facturee' => $calcul['quantiteFacturee'],
                'tarif_applique' => $calcul['tarif'],
                'montant' => $calcul['montant'],
                'special' => $special,
                'contenu' => $special ? trim($donnees['contenu']) : null,
                'unite' => $special ? $donnees['unite'] : null,
                'agence_retrait_id' => $agence->id,
                'statut' => 'RECU_CHINE',
                'cree_par_admin_id' => $auteur->id,
            ]);
            $colis->setRelation('agenceRetrait', $agence);
            $colis->position = $this->lieuParDefaut($colis, 'RECU_CHINE');
            $colis->save();

            $annonce?->update(['statut' => 'RECU']);
            $this->noterEtape($colis, 'RECU_CHINE', $colis->position, $auteur, (bool) ($donnees['whatsapp'] ?? false));

            $this->journal->noter($auteur, 'COLIS_CREE', 'COLIS', $colis->code, array_filter([
                'client' => $client->code,
                'montant' => $colis->montant,
                'annonce' => $annonce?->code,
                'special' => $special ? $colis->contenu : null,
            ], fn ($valeur) => $valeur !== null));

            return $colis->refresh();
        });
    }

    /**
     * Colis ordinaire : tarif et minimum facturé des paramètres.
     *
     * @param  array<string, mixed>  $donnees
     * @return array{quantite: string, quantiteFacturee: string, tarif: int, montant: int}
     */
    private static function calculTarifGeneral(array $donnees): array
    {
        $parametres = Parametres::charger();
        $aerien = $donnees['fret'] === 'AERIEN';

        return CalculFret::calculer(
            (string) $donnees['quantite'],
            $aerien ? $parametres->minimum_aerien : $parametres->minimum_maritime,
            $aerien ? $parametres->tarif_aerien : $parametres->tarif_maritime,
        );
    }

    /**
     * Colis spécial : prix par unité fixé par l'admin (kg ou pièce en aérien, m³ en maritime),
     * sans minimum facturé, toujours arrondi à la centaine supérieure.
     *
     * @param  array<string, mixed>  $donnees
     * @return array{quantite: string, quantiteFacturee: string, tarif: int, montant: int}
     *
     * @throws ValidationException
     */
    private static function calculSpecial(array $donnees): array
    {
        if (! in_array($donnees['unite'], Colis::UNITES[$donnees['fret']], true)) {
            throw ValidationException::withMessages(['unite' => $donnees['fret'] === 'AERIEN'
                ? 'En aérien, le prix se fixe par kg ou par pièce.'
                : 'En maritime, le prix se fixe par m³.']);
        }
        if ($donnees['unite'] === 'PIECE' && ! preg_match('/^\d+$/', (string) $donnees['quantite'])) {
            throw ValidationException::withMessages(['quantite' => 'Entrez un nombre entier de pièces.']);
        }

        return CalculFret::calculer((string) $donnees['quantite'], '0', (int) $donnees['prixUnitaire']);
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function clientDeLExpedition(array $donnees, Agence $agence, Admin $auteur): Client
    {
        $existant = trim((string) ($donnees['clientCode'] ?? '')) !== '';
        $nouveau = $donnees['nouveauClient'] ?? null;
        if ($existant === ($nouveau !== null)) {
            throw ValidationException::withMessages(['clientCode' => 'Choisissez un client existant ou créez-en un nouveau.']);
        }
        if ($existant) {
            return Client::whereRaw('upper(code) = ?', [mb_strtoupper(trim($donnees['clientCode']))])->first()
                ?? throw ValidationException::withMessages(['clientCode' => 'Client introuvable.']);
        }

        return $this->annuaire->creerFiche($nouveau['nom'], $nouveau['telephone'], $nouveau['email'] ?? null,
            $nouveau['ville'], $agence, false, $auteur, 'nouveauClient.');
    }

    private function annonceLiee(?string $code, Client $client): ?Annonce
    {
        if ($code === null || trim($code) === '') {
            return null;
        }
        $annonce = Annonce::where('code', trim($code))->where('client_id', $client->id)->first()
            ?? throw ValidationException::withMessages(['annonceCode' => "Cette annonce n'appartient pas à ce client."]);
        if ($annonce->statut !== 'EN_ATTENTE') {
            throw ValidationException::withMessages(['annonceCode' => $annonce->statut === 'RECU'
                ? 'Cette annonce a déjà donné lieu à une expédition.'
                : 'Cette annonce a été annulée par le client.']);
        }

        return $annonce;
    }

    /** FL-XXXX-CMR, tiré au hasard et unique (5 chiffres si les 4 chiffres deviennent rares). */
    private function nouveauCode(): string
    {
        for ($essai = 0; $essai < 50; $essai++) {
            $chiffres = $essai < 30 ? 4 : 5;
            $code = 'FL-'.random_int(10 ** ($chiffres - 1), 10 ** $chiffres - 1).'-CMR';
            if (! Colis::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Impossible de générer un code colis unique');
    }

    // ======================================================= changement d'étape

    /**
     * La remise au client (RETIRE) se fait depuis la remise au guichet. Revenir à une étape précédente
     * (qui remet à zéro le compte du stockage) est réservé au super admin, avec un motif.
     *
     * @param  array{statut: string, lieu?: string|null, arriveeEstimee?: string|null, whatsapp?: bool|null, motif?: string|null}  $donnees
     *
     * @throws ValidationException
     */
    public function changerEtape(string $code, array $donnees, Admin $auteur): Colis
    {
        $colis = Colis::with('agenceRetrait')->where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if ($colis->estRetire()) {
            throw ValidationException::withMessages(['general' => 'Ce colis a déjà été remis au client.']);
        }
        $statut = $donnees['statut'];
        if ($statut === 'RETIRE') {
            throw ValidationException::withMessages(['general' => "La remise d'un colis se fait depuis « Remise au guichet » (paiement et pièce d'identité vérifiés)."]);
        }

        $avant = $colis->statut;
        $recul = array_search($statut, Colis::ETAPES, true) < array_search($avant, Colis::ETAPES, true);
        $motif = $recul ? trim((string) ($donnees['motif'] ?? '')) : null;
        if ($recul && ! $auteur->super_admin) {
            throw ValidationException::withMessages(['general' => 'Revenir à une étape précédente est réservé au super admin.']);
        }
        if ($recul && mb_strlen($motif) < 5) {
            throw ValidationException::withMessages(['motif' => 'Expliquez pourquoi le colis revient en arrière.']);
        }
        $saisie = trim((string) ($donnees['lieu'] ?? ''));
        $lieu = $saisie === ''
            ? ($statut === $avant ? $colis->position : $this->lieuParDefaut($colis, $statut))
            : $saisie;
        $arrivee = ($donnees['arriveeEstimee'] ?? null) ?: null;

        $rienAChanger = $statut === $avant && $lieu === $colis->position && $arrivee === $colis->arrivee_estimee?->toDateString();
        if ($rienAChanger) {
            return $colis;
        }

        return DB::transaction(function () use ($colis, $statut, $avant, $lieu, $arrivee, $auteur, $donnees, $motif): Colis {
            $colis->statut = $statut;
            $colis->position = $lieu;
            $colis->arrivee_estimee = $arrivee;
            if ($statut === 'PRET_RETRAIT' && $colis->pret_depuis === null) {
                $colis->pret_depuis = now(); // début du compte des jours de stockage
            } elseif ($statut !== 'PRET_RETRAIT') {
                $colis->pret_depuis = null; // retour en arrière (correction) : plus en agence
            }
            $colis->modifie_le = now();
            $colis->save();

            $this->noterEtape($colis, $statut, $lieu, $auteur, (bool) ($donnees['whatsapp'] ?? false), $motif);
            $this->journal->noter($auteur, 'COLIS_ETAPE', 'COLIS', $colis->code, array_filter([
                'avant' => $avant,
                'apres' => $statut,
                'lieu' => $lieu,
                'motif' => $motif,
            ], fn ($valeur) => $valeur !== null));

            return $colis;
        });
    }

    // ================================================================ correction

    /**
     * Correction d'une erreur de saisie par un super admin, avec un motif (journal + historique du colis).
     * Le mode d'envoi, le client et le type (ordinaire / spécial) ne changent pas. Le prix n'est recalculé
     * que si la quantité ou le prix spécial change, avec le tarif appliqué à la création ; un colis payé
     * (ou dont la preuve attend) garde son montant.
     *
     * @param  array{description: string, cartons: int, quantite: string, valeurDeclaree?: int|null, agenceId: int, contenu?: string|null, unite?: string|null, prixUnitaire?: int|null, motif: string}  $donnees
     *
     * @throws ValidationException
     */
    public function corriger(string $code, array $donnees, Admin $auteur): Colis
    {
        $colis = Colis::with('agenceRetrait')->where('code', $code)->first()
            ?? throw ValidationException::withMessages(['general' => 'Colis introuvable.']);
        if ($colis->estRetire()) {
            throw ValidationException::withMessages(['general' => 'Ce colis a déjà été remis au client : il ne se corrige plus.']);
        }

        $agence = ProfilService::agenceDeRetrait((int) $donnees['agenceId']);
        if ($agence->id !== $colis->agence_retrait_id && $colis->statut === 'PRET_RETRAIT') {
            throw ValidationException::withMessages(['agenceId' => "Le colis attend déjà à l’agence {$colis->agenceRetrait->nom} : changez d’abord son étape."]);
        }

        $nouveau = [
            'description' => trim($donnees['description']),
            'cartons' => (int) $donnees['cartons'],
            'valeur_declaree' => isset($donnees['valeurDeclaree']) ? (int) $donnees['valeurDeclaree'] : null,
            'agence_retrait_id' => $agence->id,
        ];
        $quantite = number_format((float) $donnees['quantite'], 3, '.', '');
        if ($colis->special) {
            foreach (['contenu' => 'Précisez ce que contient le colis.', 'unite' => "Choisissez l'unité de prix.", 'prixUnitaire' => 'Entrez le prix par unité (en FCFA).'] as $champ => $message) {
                if (blank($donnees[$champ] ?? null)) {
                    throw ValidationException::withMessages([$champ => $message]);
                }
            }
            $nouveau['contenu'] = trim($donnees['contenu']);
            $nouveau['unite'] = $donnees['unite'];
            $prixChange = $quantite !== $colis->quantite || $donnees['unite'] !== $colis->unite || (int) $donnees['prixUnitaire'] !== $colis->tarif_applique;
            $calcul = $prixChange ? self::calculSpecial([...$donnees, 'fret' => $colis->fret]) : null;
        } else {
            $parametres = Parametres::charger();
            $aerien = $colis->fret === 'AERIEN';
            $calcul = $quantite !== $colis->quantite
                ? CalculFret::calculer($quantite, $aerien ? $parametres->minimum_aerien : $parametres->minimum_maritime, $colis->tarif_applique)
                : null;
        }
        if ($calcul !== null) {
            $nouveau += [
                'quantite' => $calcul['quantite'],
                'quantite_facturee' => $calcul['quantiteFacturee'],
                'tarif_applique' => $calcul['tarif'],
                'montant' => $calcul['montant'],
            ];
        }

        $changements = self::changements($colis, $nouveau, $agence);
        if ($changements === []) {
            throw ValidationException::withMessages(['general' => 'Rien n’a changé : modifiez au moins un champ.']);
        }
        if (($nouveau['montant'] ?? $colis->montant) !== $colis->montant && in_array($colis->statut_paiement, ['PAYE', 'PREUVE_ENVOYEE'], true)) {
            throw ValidationException::withMessages(['general' => $colis->statut_paiement === 'PAYE'
                ? 'Ce colis est déjà payé : son montant ne peut plus changer.'
                : 'Une preuve de paiement attend d’être vérifiée : traitez-la avant de changer le montant.']);
        }

        return DB::transaction(function () use ($colis, $nouveau, $changements, $donnees, $auteur): Colis {
            $colis->fill($nouveau);
            $colis->modifie_le = now();
            $colis->save();

            $this->journal->noter($auteur, 'COLIS_CORRIGE', 'COLIS', $colis->code, [
                'changements' => $changements,
                'motif' => trim($donnees['motif']),
            ]);

            return $colis->refresh();
        });
    }

    /**
     * Ce qui change, en clair : « Cartons : 2 → 3 », « Montant : 4 200 FCFA → 6 300 FCFA ».
     *
     * @param  array<string, mixed>  $nouveau
     * @return list<string>
     */
    private static function changements(Colis $colis, array $nouveau, Agence $agence): array
    {
        $fcfa = fn (?int $montant): string => $montant === null ? '—' : FactureService::fcfa($montant);
        $libelles = [
            'description' => ['Description', fn ($v) => $v],
            'contenu' => ['Contenu', fn ($v) => $v],
            'cartons' => ['Cartons', fn ($v) => (string) $v],
            'valeur_declaree' => ['Valeur déclarée', $fcfa],
            'unite' => ['Unité de prix', fn ($v) => Colis::libelleUnite($v ?? $colis->uniteFacturee())],
            'quantite' => ['Quantité', fn ($v) => rtrim(rtrim((string) $v, '0'), '.')],
            'tarif_applique' => ['Prix par unité', $fcfa],
            'montant' => ['Montant', $fcfa],
            'agence_retrait_id' => ['Agence de retrait', fn ($v) => $v === $agence->id ? $agence->nom : $colis->agenceRetrait->nom],
        ];

        $lignes = [];
        foreach ($libelles as $champ => [$libelle, $texte]) {
            if (array_key_exists($champ, $nouveau) && $nouveau[$champ] !== $colis->{$champ}) {
                $lignes[] = "{$libelle} : {$texte($colis->{$champ})} → {$texte($nouveau[$champ])}";
            }
        }

        return $lignes;
    }

    private function noterEtape(Colis $colis, string $statut, ?string $lieu, Admin $auteur, bool $whatsapp, ?string $motif = null): void
    {
        HistoriqueColis::create([
            'colis_id' => $colis->id,
            'statut' => $statut,
            'lieu' => $lieu,
            'date' => now(),
            'admin_id' => $auteur->id,
            'agence_id' => $auteur->agence_id,
            'whatsapp_propose' => $whatsapp,
            'motif' => $motif,
        ]);
    }

    /** Position proposée quand l'admin n'en saisit pas. */
    private function lieuParDefaut(Colis $colis, string $statut): string
    {
        $villeChine = self::villeChine($colis->fret) ?? 'Chine';
        $aerien = $colis->fret === 'AERIEN';

        return match ($statut) {
            'RECU_CHINE' => "Entrepôt {$villeChine}",
            'EN_TRANSIT' => $aerien ? "Vol {$villeChine} → Douala" : 'Navire au départ de la Chine',
            'DEDOUANEMENT' => $aerien ? 'Aéroport de Douala' : 'Port de Douala',
            default => 'Agence '.$colis->agenceRetrait->nom,
        };
    }

    private static function villeChine(string $fret): ?string
    {
        return AdresseChine::where('fret', $fret)->value('ville');
    }

    // ================================================================ lecture admin

    /**
     * Tous les colis, du plus récent au plus ancien (tableau de bord).
     *
     * @return list<array<string, mixed>>
     */
    public function listeAdmin(): array
    {
        return Colis::with(['client', 'agenceRetrait'])->latest('cree_le')->latest('id')->get()
            ->map(fn (Colis $colis): array => array_filter([
                'code' => $colis->code,
                'description' => $colis->description,
                'client' => self::clientDe($colis),
                'fret' => $colis->fret,
                'quantite' => $colis->quantite,
                'unite' => $colis->uniteFacturee(),
                'special' => $colis->special,
                'contenu' => $colis->contenu,
                'cartons' => $colis->cartons,
                'statut' => $colis->statut,
                'paiement' => $colis->statut_paiement,
                'montant' => $colis->montant,
                'agence' => $colis->agenceRetrait->nom,
                'pretDepuis' => $colis->pret_depuis?->toIso8601ZuluString(),
                'creeLe' => $colis->cree_le->toIso8601ZuluString(),
            ], fn ($valeur) => $valeur !== null))->all();
    }

    /**
     * Détail d'un colis avec son historique (admin).
     *
     * @return array<string, mixed>
     */
    public function detailAdmin(Colis $colis): array
    {
        $colis->loadMissing(['client', 'agenceRetrait', 'annonce', 'historique.admin', 'historique.agence', 'preuves.traitePar.agence']);

        return array_filter([
            'code' => $colis->code,
            'description' => $colis->description,
            'client' => self::clientDe($colis),
            'fret' => $colis->fret,
            'quantite' => $colis->quantite,
            'unite' => $colis->uniteFacturee(),
            'special' => $colis->special,
            'contenu' => $colis->contenu,
            'quantiteFacturee' => $colis->quantite_facturee,
            'tarifApplique' => $colis->tarif_applique,
            'cartons' => $colis->cartons,
            'valeurDeclaree' => $colis->valeur_declaree,
            'statut' => $colis->statut,
            'paiement' => $colis->statut_paiement,
            'montant' => $colis->montant,
            'agence' => $colis->agenceRetrait->nom,
            'depart' => self::villeChine($colis->fret),
            'position' => $colis->position,
            'arriveeEstimee' => $colis->arrivee_estimee?->toDateString(),
            'pretDepuis' => $colis->pret_depuis?->toIso8601ZuluString(),
            'annonce' => $colis->annonce?->code,
            'creeLe' => $colis->cree_le->toIso8601ZuluString(),
            'historique' => [
                ...$colis->historique->values()->map(fn (HistoriqueColis $h, int $i): array => array_filter([
                    'type' => $h->statut === 'RETIRE' ? 'RETRAIT' : ($i === 0 ? 'CREATION' : 'ETAPE'),
                    'date' => $h->date->toIso8601ZuluString(),
                    'statut' => $h->statut,
                    'lieu' => $h->lieu,
                    'par' => ['nom' => $h->admin->nom, 'agence' => $h->agence->nom],
                    'whatsapp' => $h->whatsapp_propose,
                    'motif' => $h->motif,
                ], fn ($valeur) => $valeur !== null))->all(),
                ...$colis->preuves->flatMap(fn (PreuvePaiement $preuve): array => self::evenementsPaiement($preuve))->all(),
                ...self::corrections($colis),
            ],
        ], fn ($valeur) => $valeur !== null);
    }

    /**
     * Corrections faites par un super admin (tirées du journal) : ce qui a changé et pourquoi.
     *
     * @return list<array<string, mixed>>
     */
    private static function corrections(Colis $colis): array
    {
        return JournalAction::with(['admin', 'agence'])->where('action', 'COLIS_CORRIGE')
            ->where('cible_type', 'COLIS')->where('cible_code', $colis->code)->oldest('date')->get()
            ->map(fn (JournalAction $correction): array => [
                'type' => 'CORRECTION',
                'date' => $correction->date->toIso8601ZuluString(),
                'par' => ['nom' => $correction->admin->nom, 'agence' => $correction->agence->nom],
                'note' => implode(' · ', $correction->details['changements'] ?? []),
                'motif' => $correction->details['motif'] ?? null,
            ])->all();
    }

    /**
     * Preuve envoyée par le client, puis décision de l'admin (Orange Money · 58 500 FCFA).
     *
     * @return list<array<string, mixed>>
     */
    private static function evenementsPaiement(PreuvePaiement $preuve): array
    {
        $note = ($preuve->operateur === 'ORANGE_MONEY' ? 'Orange Money' : 'MTN MoMo').' · '.FactureService::fcfa($preuve->montant_attendu);
        $evenements = [['type' => 'PREUVE', 'date' => $preuve->envoye_le->toIso8601ZuluString(), 'par' => 'CLIENT', 'note' => $note]];
        if ($preuve->statut !== 'EN_ATTENTE' && $preuve->traitePar && $preuve->traite_le) {
            $evenements[] = [
                'type' => $preuve->statut === 'VALIDEE' ? 'PAIEMENT_VALIDE' : 'PAIEMENT_REFUSE',
                'date' => $preuve->traite_le->toIso8601ZuluString(),
                'par' => ['nom' => $preuve->traitePar->nom, 'agence' => $preuve->traitePar->agence->nom],
                'note' => $preuve->statut === 'VALIDEE' ? $note : 'Motif : '.$preuve->motif_refus,
            ];
        }

        return $evenements;
    }

    /**
     * @return array<string, mixed>
     */
    private static function clientDe(Colis $colis): array
    {
        $client = $colis->client;

        return array_filter([
            'code' => $client->code,
            'nom' => $client->nom,
            'telephone' => $client->telephone,
            'email' => $client->email,
            'ville' => $client->ville,
        ], fn ($valeur) => $valeur !== null);
    }

    // =============================================================== lecture client

    /**
     * Colis du client, du plus récent au plus ancien.
     *
     * @return list<array<string, mixed>>
     */
    public function mesColis(Client $client): array
    {
        $parametres = Parametres::charger();
        $villes = AdresseChine::pluck('ville', 'fret');

        return Colis::with(['agenceRetrait', 'historique', 'preuves'])->where('client_id', $client->id)
            ->latest('cree_le')->latest('id')->get()
            ->map(fn (Colis $colis): array => self::versClient($colis, $parametres, $villes->all()))->all();
    }

    /**
     * Un colis du client connecté ; celui d'un autre client est « introuvable ».
     *
     * @return array<string, mixed>|null
     */
    public function unColis(Client $client, string $code): ?array
    {
        $colis = Colis::with(['agenceRetrait', 'historique', 'preuves'])->where('code', $code)->where('client_id', $client->id)->first();

        return $colis ? self::versClient($colis, Parametres::charger(), AdresseChine::pluck('ville', 'fret')->all()) : null;
    }

    /**
     * @param  array<string, string>  $villes  fret → ville de départ en Chine
     * @return array<string, mixed>
     */
    private static function versClient(Colis $colis, Parametres $parametres, array $villes): array
    {
        $retrait = $colis->historique->last(fn (HistoriqueColis $h): bool => $h->statut === 'RETIRE');

        return array_filter([
            'code' => $colis->code,
            'description' => $colis->description,
            'fret' => $colis->fret,
            'quantite' => $colis->quantite,
            'unite' => $colis->uniteFacturee(),
            'special' => $colis->special,
            'contenu' => $colis->contenu,
            'quantiteFacturee' => $colis->quantite_facturee,
            'tarifApplique' => $colis->tarif_applique,
            'cartons' => $colis->cartons,
            'valeurDeclaree' => $colis->valeur_declaree,
            'depart' => $villes[$colis->fret] ?? null,
            'arrivee' => $colis->agenceRetrait->nom,
            'statut' => $colis->statut,
            'paiement' => $colis->statut_paiement,
            'motifRefus' => $colis->motifRefus(),
            'montant' => $colis->montant,
            'position' => $colis->position,
            'arriveeEstimee' => $colis->arrivee_estimee?->toDateString(),
            'pretDepuis' => $colis->pret_depuis?->toIso8601ZuluString(),
            'gratuitJusquau' => $colis->pret_depuis?->copy()->addDays($parametres->jours_gratuits)->toIso8601ZuluString(),
            'retireLe' => $retrait?->date->toIso8601ZuluString(),
            'historique' => $colis->historique->map(fn (HistoriqueColis $h): array => [
                'statut' => $h->statut,
                'date' => $h->date->toIso8601ZuluString(),
                'lieu' => $h->lieu,
            ])->values()->all(),
        ], fn ($valeur) => $valeur !== null);
    }
}
