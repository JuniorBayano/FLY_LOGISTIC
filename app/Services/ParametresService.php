<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AdresseChine;
use App\Models\Agence;
use App\Models\MotifRefus;
use App\Models\Parametres;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Réglages de l'entreprise : lecture publique (tous les écrans) et modification (super admin, écran Paramètres).
 * Toute modification est notée dans le journal des actions. Reprise de ParametresService.java.
 */
class ParametresService
{
    public function __construct(private JournalService $journal) {}

    /**
     * Ce dont les écrans ont besoin : tarifs, numéros de paiement, adresses Chine, agences de retrait actives.
     * Même forme que l'ancien GET /api/public/configuration. Null si les réglages n'existent pas encore (base vide).
     *
     * @return array<string, mixed>|null
     */
    public function configurationPublique(): ?array
    {
        $p = Parametres::find(1);
        if ($p === null) {
            return null;
        }

        return [
            'tarifs' => [
                'aerien' => $p->tarif_aerien,
                'minimumAerien' => $p->minimum_aerien,
                'maritime' => $p->tarif_maritime,
                'minimumMaritime' => $p->minimum_maritime,
                'joursGratuits' => $p->jours_gratuits,
                'stockageParJour' => $p->stockage_par_jour,
                'rappels' => $p->rappels_stockage,
                'bloquerRemiseSiImpaye' => $p->bloquer_remise_si_impaye,
            ],
            'paiement' => [
                'nomCompte' => $p->nom_compte_paiement,
                'orangeMoney' => $p->numero_orange_money,
                'mtnMomo' => $p->numero_mtn_momo,
                'motifsRefus' => $this->motifs(),
            ],
            'adresses' => $this->adresses(),
            'agences' => Agence::where('pays', 'CAMEROUN')->where('actif', true)->orderBy('id')->get()
                ->map(fn (Agence $a): array => array_filter([
                    'id' => $a->id,
                    'nom' => $a->nom,
                    'adresse' => $a->adresse,
                    'horaires' => $a->horaires,
                    'note' => $a->note,
                    'whatsapp' => $a->whatsapp,
                ], fn ($valeur) => $valeur !== null))
                ->all(),
        ];
    }

    /**
     * Écran Paramètres (super admin), même forme que l'ancien GET /api/admin/parametres.
     *
     * @return array<string, mixed>
     */
    public function lire(): array
    {
        $p = Parametres::with('modifiePar')->findOrFail(1);

        return [
            'tarifs' => [
                'aerien' => $p->tarif_aerien,
                'minimumAerien' => $p->minimum_aerien,
                'maritime' => $p->tarif_maritime,
                'minimumMaritime' => $p->minimum_maritime,
            ],
            'stockage' => [
                'joursGratuits' => $p->jours_gratuits,
                'parJour' => $p->stockage_par_jour,
                'rappels' => $p->rappels_stockage,
                'bloquer' => $p->bloquer_remise_si_impaye,
            ],
            'paiement' => [
                'nomCompte' => $p->nom_compte_paiement,
                'orangeMoney' => $p->numero_orange_money,
                'mtnMomo' => $p->numero_mtn_momo,
                'motifs' => $this->motifs(),
            ],
            'whatsapp' => [
                'reception' => $p->wa_reception,
                'statut' => $p->wa_statut,
                'valide' => $p->wa_paiement_valide,
                'refuse' => $p->wa_paiement_refuse,
                'relance' => $p->wa_relance,
            ],
            'agences' => Agence::orderBy('id')->get()->map(fn (Agence $a): array => [
                'id' => $a->id,
                'nom' => $a->nom,
                'pays' => $a->pays,
                'adresse' => $a->adresse,
                'horaires' => $a->horaires,
                'note' => $a->note,
                'whatsapp' => $a->whatsapp,
                'actif' => $a->actif,
            ])->all(),
            'adresses' => $this->adresses(),
            'admins' => Admin::with('agence')->orderBy('id')->get()->map(fn (Admin $a): array => self::resumeAdmin($a))->all(),
            'modifieLe' => $p->modifie_le->toIso8601ZuluString(),
            'modifiePar' => $p->modifiePar?->nom,
        ];
    }

    /**
     * @return array{id: int, nom: string, email: string, agence: string, superAdmin: bool, actif: bool}
     */
    public static function resumeAdmin(Admin $admin): array
    {
        return [
            'id' => $admin->id,
            'nom' => $admin->nom,
            'email' => $admin->email,
            'agence' => $admin->agence->nom,
            'superAdmin' => $admin->super_admin,
            'actif' => $admin->actif,
        ];
    }

    /**
     * Enregistre tout l'écran Paramètres en une fois (bouton « Enregistrer les modifications »).
     *
     * @param  array<string, mixed>  $donnees  données validées par ParametresRequest
     *
     * @throws ValidationException si une règle n'est pas respectée (rien n'est enregistré)
     */
    public function enregistrer(array $donnees, Admin $auteur): void
    {
        DB::transaction(function () use ($donnees, $auteur): void {
            $avant = $this->lire();

            $this->appliquerTarifsStockagePaiement($donnees);
            $this->appliquerMotifs($donnees['paiement']['motifs']);
            $this->appliquerAgences($donnees['agences']);
            $this->appliquerAdresses($donnees['adresses']);
            $adminsModifies = $this->appliquerAdmins($donnees['admins'], $auteur);

            Parametres::whereKey(1)->update(['modifie_le' => now(), 'modifie_par_admin_id' => $auteur->id]);

            $apres = $this->lire();
            $sections = array_values(array_filter(
                ['tarifs', 'stockage', 'paiement', 'whatsapp', 'agences', 'adresses'],
                fn (string $section): bool => $avant[$section] != $apres[$section],
            ));
            if ($adminsModifies !== []) {
                $sections[] = 'admins';
            }

            if ($sections !== []) {
                $details = ['sections' => $sections];
                if (in_array('tarifs', $sections, true)) {
                    $details['tarifs'] = ['avant' => $avant['tarifs'], 'apres' => $apres['tarifs']];
                }
                if ($adminsModifies !== []) {
                    $details['admins'] = $adminsModifies;
                }
                $this->journal->noter($auteur, 'PARAMETRES_MODIFIES', 'PARAMETRES', null, $details);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private function appliquerTarifsStockagePaiement(array $d): void
    {
        $rappels = array_values(array_unique(array_map('intval', $d['stockage']['rappels'])));
        sort($rappels);

        Parametres::whereKey(1)->update([
            'tarif_aerien' => $d['tarifs']['aerien'],
            'minimum_aerien' => self::echelle($d['tarifs']['minimumAerien']),
            'tarif_maritime' => $d['tarifs']['maritime'],
            'minimum_maritime' => self::echelle($d['tarifs']['minimumMaritime']),
            'jours_gratuits' => $d['stockage']['joursGratuits'],
            'stockage_par_jour' => $d['stockage']['parJour'],
            'rappels_stockage' => json_encode($rappels),
            'bloquer_remise_si_impaye' => $d['stockage']['bloquer'],
            'nom_compte_paiement' => trim($d['paiement']['nomCompte']),
            'numero_orange_money' => self::numero($d['paiement']['orangeMoney'], 'paiement.orangeMoney'),
            'numero_mtn_momo' => self::numero($d['paiement']['mtnMomo'], 'paiement.mtnMomo'),
            'wa_reception' => $d['whatsapp']['reception'],
            'wa_statut' => $d['whatsapp']['statut'],
            'wa_paiement_valide' => $d['whatsapp']['valide'],
            'wa_paiement_refuse' => $d['whatsapp']['refuse'],
            'wa_relance' => $d['whatsapp']['relance'],
        ]);
    }

    /**
     * Remplace la liste des motifs de refus, dans l'ordre de l'écran.
     *
     * @param  array<int, string>  $libelles
     */
    private function appliquerMotifs(array $libelles): void
    {
        $propres = array_map('trim', $libelles);
        $vus = [];
        foreach ($propres as $motif) {
            $cle = mb_strtolower($motif);
            if (isset($vus[$cle])) {
                throw ValidationException::withMessages(['paiement.motifs' => "Le motif « {$motif} » est en double."]);
            }
            $vus[$cle] = true;
        }

        MotifRefus::whereNotIn('libelle', $propres)->delete();
        foreach ($propres as $i => $libelle) {
            MotifRefus::updateOrCreate(['libelle' => $libelle], ['ordre' => $i + 1]);
        }
    }

    /**
     * Ajoute ou modifie les agences. Une agence n'est jamais supprimée : on la désactive.
     *
     * @param  array<int, array<string, mixed>>  $liste
     */
    private function appliquerAgences(array $liste): void
    {
        $noms = [];
        foreach ($liste as $agence) {
            $cle = mb_strtolower(trim($agence['nom']));
            if (isset($noms[$cle])) {
                throw ValidationException::withMessages(['agences' => 'Deux agences portent le nom « '.trim($agence['nom']).' ».']);
            }
            $noms[$cle] = true;
        }

        foreach ($liste as $d) {
            if (empty($d['id'])) {
                $agence = new Agence(['pays' => $d['pays'] ?? 'CAMEROUN']);
            } else {
                $agence = Agence::find($d['id'])
                    ?? throw ValidationException::withMessages(['agences' => "Agence introuvable (id {$d['id']})."]);
            }

            $whatsapp = preg_replace('/\D/', '', (string) ($d['whatsapp'] ?? ''));
            $agence->fill([
                'nom' => trim($d['nom']),
                'adresse' => self::vide($d['adresse'] ?? null),
                'horaires' => self::vide($d['horaires'] ?? null),
                'note' => self::vide($d['note'] ?? null),
                'whatsapp' => $whatsapp === '' ? null : $whatsapp,
                'actif' => (bool) $d['actif'],
            ])->save();
        }

        if (! Agence::where('pays', 'CAMEROUN')->where('actif', true)->exists()) {
            throw ValidationException::withMessages(['agences' => 'Gardez au moins une agence de retrait active au Cameroun.']);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $adresses
     */
    private function appliquerAdresses(array $adresses): void
    {
        foreach (['AERIEN', 'MARITIME'] as $fret) {
            $a = $adresses[$fret];
            AdresseChine::where('fret', $fret)->firstOrFail()->update([
                'ville' => trim($a['ville']),
                'adresse_chinois' => trim($a['chinois']),
                'adresse_latin' => trim($a['latin']),
                'code_postal' => self::vide($a['codePostal'] ?? null),
                'contact_nom' => self::vide($a['contact']['nom'] ?? null),
                'contact_telephone' => self::vide($a['contact']['telephone'] ?? null),
            ]);
        }
    }

    /**
     * Active / désactive des comptes admins (seuls id et actif sont pris en compte).
     *
     * @param  array<int, array{id: int, actif: bool}>  $liste
     * @return array<int, string> les changements, pour le journal
     */
    private function appliquerAdmins(array $liste, Admin $auteur): array
    {
        $changements = [];

        foreach ($liste as $d) {
            $admin = Admin::find($d['id'])
                ?? throw ValidationException::withMessages(['admins' => "Administrateur introuvable (id {$d['id']})."]);
            $actif = (bool) $d['actif'];

            if ($admin->actif === $actif) {
                continue;
            }
            if ($admin->is($auteur) && ! $actif) {
                throw ValidationException::withMessages(['admins' => 'Vous ne pouvez pas désactiver votre propre compte.']);
            }

            $admin->update(['actif' => $actif]);
            $changements[] = ($actif ? 'activé : ' : 'désactivé : ').$admin->email;
        }

        if (! Admin::where('actif', true)->where('super_admin', true)->exists()) {
            throw ValidationException::withMessages(['admins' => 'Gardez au moins un super administrateur actif.']);
        }

        return $changements;
    }

    /**
     * @return array<int, string>
     */
    private function motifs(): array
    {
        return MotifRefus::orderBy('ordre')->pluck('libelle')->all();
    }

    /**
     * @return array{AERIEN: array<string, mixed>, MARITIME: array<string, mixed>}
     */
    private function adresses(): array
    {
        $parFret = AdresseChine::all()->keyBy('fret');

        return [
            'AERIEN' => $parFret['AERIEN']->versEcran(),
            'MARITIME' => $parFret['MARITIME']->versEcran(),
        ];
    }

    /** 1 → "1.000" (3 décimales, arrondi au plus proche ; jamais de float) */
    private static function echelle(string|int|float $valeur): string
    {
        $texte = str_replace(',', '.', (string) $valeur);
        $milliemes = (int) bcadd(bcmul($texte, '1000', 1), '0.5', 0);

        return intdiv($milliemes, 1000).'.'.str_pad((string) ($milliemes % 1000), 3, '0', STR_PAD_LEFT);
    }

    private static function numero(string $saisie, string $champ): string
    {
        $numero = Telephones::normaliser($saisie);
        if (strlen($numero) !== 9) {
            throw ValidationException::withMessages([$champ => 'Entrez les 9 chiffres du numéro.']);
        }

        return $numero;
    }

    private static function vide(?string $texte): ?string
    {
        return $texte === null || trim($texte) === '' ? null : trim($texte);
    }
}
