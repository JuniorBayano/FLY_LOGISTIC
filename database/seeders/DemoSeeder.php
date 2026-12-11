<?php

namespace Database\Seeders;

use App\Services\CalculFret;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Données de démonstration, reprises de db/demo/V1_1__donnees_demo.sql et V2_1__demo_arrondi_superieur.sql.
 * Les dates sont relatives à maintenant pour que la démo reste « fraîche ».
 * Mot de passe de tous les comptes de démo : Fly@2026
 *
 * Ne s'exécute que sur une base vide (aucune agence) : il ne touche jamais à des données existantes.
 */
class DemoSeeder extends Seeder
{
    private const MOT_DE_PASSE = 'Fly@2026';

    private const ETAPES = ['RECU_CHINE', 'EN_TRANSIT', 'DEDOUANEMENT', 'PRET_RETRAIT', 'RETIRE'];

    private CarbonImmutable $maintenant;

    private string $hash;

    /** @var array<string, int> nom → id */
    private array $agences = [];

    /** @var array<string, array{id: int, agence_id: int}> email → admin */
    private array $admins = [];

    /** @var array<string, int> téléphone → id */
    private array $clients = [];

    /** @var array<string, int> code → id */
    private array $annonces = [];

    /** @var array<string, array{id: int, client_id: int, montant: int}> code → colis */
    private array $colis = [];

    public function run(): void
    {
        if (DB::table('agence')->exists()) {
            $this->command?->warn('Données déjà présentes : données de démo non chargées.');

            return;
        }

        $this->maintenant = CarbonImmutable::now();
        $this->hash = Hash::make(self::MOT_DE_PASSE);

        DB::transaction(function (): void {
            $this->agences();
            $this->admins();
            $this->parametres();
            $this->clients();
            $this->annonces();
            $this->colis();
            $this->remises();
            $this->preuves();
            $this->litiges();
            $this->compteurs();
        });
    }

    private function agences(): void
    {
        $lignes = [
            ['Douala · Akwa', 'CAMEROUN', 'Rue Joss, face Hôtel Akwa Palace, Douala', 'Lun–Sam · 08h00–18h30', '237690000000'],
            ['Douala · Port', 'CAMEROUN', 'Boulevard de la Liberté, zone portuaire, Douala', 'Lun–Ven · 08h00–17h00', '237690000000'],
            ['Yaoundé · Mvan', 'CAMEROUN', 'Carrefour Mvan, route de l’aéroport, Yaoundé', 'Lun–Sam · 08h30–18h00', '237690000001'],
            ['Chine · Guangzhou', 'CHINE', 'Entrepôt B12, 1888 Jichang Road, Baiyun District, Guangzhou', null, null],
            ['Chine · Yiwu', 'CHINE', 'Entrepôt M2, 88 Logistics Park, Choucheng Street, Yiwu', null, null],
        ];

        foreach ($lignes as [$nom, $pays, $adresse, $horaires, $whatsapp]) {
            $this->agences[$nom] = DB::table('agence')->insertGetId([
                'nom' => $nom, 'pays' => $pays, 'adresse' => $adresse, 'horaires' => $horaires, 'whatsapp' => $whatsapp, 'actif' => true,
            ]);
        }
    }

    private function admins(): void
    {
        $lignes = [
            ['Admin Douala', 'douala@fly-logistics.cm', 'Douala · Akwa', true, true],
            ['Admin Yaoundé', 'yaounde@fly-logistics.cm', 'Yaoundé · Mvan', false, true],
            ['Li Wei', 'chine.aerien@fly-logistics.cm', 'Chine · Guangzhou', false, true],
            ['Chen Mei', 'chine.maritime@fly-logistics.cm', 'Chine · Yiwu', false, true],
            ['Bernard Etoa', 'b.etoa@fly-logistics.cm', 'Douala · Port', false, false],
        ];

        foreach ($lignes as [$nom, $email, $agence, $superAdmin, $actif]) {
            $agenceId = $this->agences[$agence];
            $this->admins[$email] = [
                'id' => DB::table('admin')->insertGetId([
                    'nom' => $nom,
                    'email' => $email,
                    'mot_de_passe_hash' => $this->hash,
                    'agence_id' => $agenceId,
                    'super_admin' => $superAdmin,
                    'actif' => $actif,
                    'cree_le' => $this->maintenant->subDays(200),
                ]),
                'agence_id' => $agenceId,
            ];
        }
    }

    private function parametres(): void
    {
        DB::table('parametres')->insert([
            'id' => 1,
            'tarif_aerien' => 4120,
            'minimum_aerien' => '1.000',
            'tarif_maritime' => 123000,
            'minimum_maritime' => '0.100',
            'jours_gratuits' => 7,
            'stockage_par_jour' => 500,
            'bloquer_remise_si_impaye' => true,
            'nom_compte_paiement' => 'FLY LOGISTICS',
            'numero_orange_money' => '690000000',
            'numero_mtn_momo' => '670000000',
            'wa_reception' => true,
            'wa_statut' => true,
            'wa_paiement_valide' => true,
            'wa_paiement_refuse' => true,
            'wa_relance' => false,
            'rappels_stockage' => json_encode([5, 7]),
            'modifie_le' => $this->maintenant,
        ]);

        DB::table('adresse_chine')->insert([
            [
                'fret' => 'AERIEN', 'ville' => 'Guangzhou', 'adresse_chinois' => '广东省广州市白云区机场路1888号 B12仓',
                'adresse_latin' => 'Entrepôt B12, 1888 Jichang Road, Baiyun District, Guangzhou, Guangdong',
                'code_postal' => '510405', 'contact_nom' => 'M. Li', 'contact_telephone' => '+86 138 0000 0000',
            ],
            [
                'fret' => 'MARITIME', 'ville' => 'Yiwu', 'adresse_chinois' => '浙江省义乌市稠城街道物流园88号 M2仓',
                'adresse_latin' => 'Entrepôt M2, 88 Logistics Park, Choucheng Street, Yiwu, Zhejiang',
                'code_postal' => '322000', 'contact_nom' => 'Mme Chen', 'contact_telephone' => '+86 139 0000 0000',
            ],
        ]);

        DB::table('motif_refus')->insert([
            ['libelle' => 'Capture illisible', 'ordre' => 1],
            ['libelle' => 'Montant incorrect', 'ordre' => 2],
            ['libelle' => 'Mauvais compte', 'ordre' => 3],
            ['libelle' => 'ID déjà utilisé', 'ordre' => 4],
        ]);
    }

    /**
     * Clients sans compte (dernier champ à false) : fiche créée par un admin, pas encore inscrit.
     */
    private function clients(): void
    {
        $lignes = [
            ['CL-0482', 'Alexandre Martin', '699412188', 'alex.martin@mail.cm', 'Douala', 'Akwa', 'Douala · Akwa', false, '2024-03-12', true],
            ['CL-0517', 'Boutique Akwa Luxe', '670552109', 'contact@akwaluxe.cm', 'Douala', 'Akwa', 'Douala · Akwa', true, '2024-06-02', true],
            ['CL-0588', 'Ets Fotso', '699001122', 'ets.fotso@gmail.com', 'Douala', 'Bonabéri', 'Douala · Port', true, '2024-11-20', true],
            ['CL-0603', 'Mbarga Célestin', '677901452', 'mbarga.c@yahoo.fr', 'Yaoundé', 'Mvan', 'Yaoundé · Mvan', false, '2025-01-20', true],
            ['CL-0611', 'Danielle Eboa', '677123390', 'd.eboa@gmail.com', 'Douala', 'Bonapriso', 'Douala · Akwa', false, '2025-02-08', true],
            ['CL-0640', 'Henri Kamga', '655081422', 'hkamga@gmail.com', 'Douala', 'Port', 'Douala · Port', false, '2025-04-15', true],
            ['CL-0655', 'Sylvie Abena', '678340921', 'sylvie.abena@gmail.com', 'Yaoundé', 'Bastos', 'Yaoundé · Mvan', false, '2025-05-30', true],
            ['CL-0702', 'Marcelle Tchinda', '691770543', 'm.tchinda@gmail.com', 'Douala', 'Akwa', 'Douala · Akwa', false, '2025-07-01', true],
            ['CL-0718', 'Ets Ngono & Fils', '694221830', null, 'Douala', 'Deïdo', 'Douala · Akwa', true, '2025-09-10', true],
            ['CL-0731', 'Jean-Paul Essomba', '699887766', null, 'Yaoundé', null, 'Yaoundé · Mvan', false, '2026-09-28', false],
            ['CL-0745', 'Paul Nkodo', '677554433', 'paul.nkodo@gmail.com', 'Douala', 'Bali', 'Douala · Akwa', false, '2026-01-10', true],
        ];

        foreach ($lignes as [$code, $nom, $telephone, $email, $ville, $quartier, $agence, $professionnel, $depuis, $compte]) {
            $date = CarbonImmutable::parse($depuis, 'UTC');
            $this->clients[$telephone] = DB::table('client')->insertGetId([
                'code' => $code,
                'nom' => $nom,
                'telephone' => $telephone,
                'email' => $email,
                'ville' => $ville,
                'quartier' => $quartier,
                'agence_preferee_id' => $this->agences[$agence],
                'professionnel' => $professionnel,
                'mot_de_passe_hash' => $compte ? $this->hash : null,
                'inscrit_le' => $compte ? $date : null,
                'cree_le' => $date,
                'cree_par_admin_id' => $compte ? null : $this->admins['yaounde@fly-logistics.cm']['id'],
            ]);
        }
    }

    private function annonces(): void
    {
        $lignes = [
            ['AN-121', '677123390', 'Perruques et mèches', 'AERIEN', 1, 'Xuchang Hair Co.', 'YT8890045671', 'Douala · Akwa', 'EN_ATTENTE', 0.3],
            ['AN-118', '699412188', '2 cartons de téléphones', 'AERIEN', 2, 'Shenzhen Hua Tech', 'SF1420098812', 'Douala · Akwa', 'EN_ATTENTE', 2],
            ['AN-116', '699001122', 'Chaises de bureau', 'MARITIME', 12, 'Foshan Furniture', null, 'Douala · Port', 'EN_ATTENTE', 4],
            ['AN-110', '677901452', 'Électroménager', 'AERIEN', 2, 'Midea Store', 'JD0098812231', 'Yaoundé · Mvan', 'RECU', 12],
            ['AN-104', '699412188', 'Textiles & vêtements', 'MARITIME', 6, 'Yiwu Fashion Store', 'YT8890012345', 'Douala · Port', 'RECU', 29],
            ['AN-099', '678340921', 'Montres', 'AERIEN', 1, null, null, 'Yaoundé · Mvan', 'ANNULEE', 15],
        ];

        foreach ($lignes as [$code, $telephone, $description, $fret, $cartons, $fournisseur, $suivi, $agence, $statut, $jours]) {
            $this->annonces[$code] = DB::table('annonce')->insertGetId([
                'code' => $code,
                'client_id' => $this->clients[$telephone],
                'description' => $description,
                'fret' => $fret,
                'cartons' => $cartons,
                'fournisseur' => $fournisseur,
                'suivi_fournisseur' => $suivi,
                'agence_retrait_id' => $this->agences[$agence],
                'statut' => $statut,
                'cree_le' => $this->ilYA($jours),
                'annulee_le' => $statut === 'ANNULEE' ? $this->ilYA($jours - 1) : null,
            ]);
        }
    }

    /**
     * cree = jours depuis la réception en Chine ; pret = jours depuis l'arrivée en agence ;
     * retire = jours depuis la remise (null si pas retiré). Montant calculé avec les tarifs (centaine supérieure).
     */
    private function colis(): void
    {
        $lignes = [
            ['FL-9842-CMR', '699412188', 'Électronique & PC', 'AERIEN', 2, 600000, '14.2', 'Douala · Akwa', 'PRET_RETRAIT', 'PREUVE_ENVOYEE', null, 8, 1, null],
            ['FL-7314-CMR', '677123390', 'Cosmétiques', 'AERIEN', 1, 250000, '9.0', 'Douala · Akwa', 'DEDOUANEMENT', 'PREUVE_ENVOYEE', null, 5, null, null],
            ['FL-6309-CMR', '655081422', 'Pièces auto', 'MARITIME', 4, 900000, '1.2', 'Douala · Port', 'EN_TRANSIT', 'PAYE', null, 15, null, null],
            ['FL-5201-CMR', '691770543', 'Chaussures', 'AERIEN', 3, 400000, '22.5', 'Douala · Akwa', 'PRET_RETRAIT', 'PAYE', null, 16, 9, null],
            ['FL-4987-CMR', '670552109', 'Téléphones', 'AERIEN', 4, 2500000, '31.0', 'Douala · Akwa', 'RECU_CHINE', 'PREUVE_ENVOYEE', null, 1, null, null],
            ['FL-4410-CMR', '699412188', 'Textiles & vêtements', 'MARITIME', 6, 1200000, '2.0', 'Douala · Port', 'EN_TRANSIT', 'PAYE', 'AN-104', 27, null, null],
            ['FL-3920-CMR', '677901452', 'Électroménager', 'AERIEN', 2, 800000, '24.9', 'Yaoundé · Mvan', 'PRET_RETRAIT', 'PREUVE_ENVOYEE', 'AN-110', 10, 2, null],
            ['FL-8233-CMR', '699887766', 'Vêtements enfants', 'AERIEN', 1, 150000, '8.0', 'Yaoundé · Mvan', 'PRET_RETRAIT', 'PAYE', null, 10, 3, null],
            ['FL-8017-CMR', '694221830', 'Matériel de coiffure', 'AERIEN', 2, 350000, '18.4', 'Douala · Akwa', 'PRET_RETRAIT', 'A_PAYER', null, 18, 11, null],
            ['FL-7790-CMR', '678340921', 'Sacs à main', 'AERIEN', 1, 200000, '5.5', 'Yaoundé · Mvan', 'EN_TRANSIT', 'PREUVE_ENVOYEE', null, 4, null, null],
            ['FL-7655-CMR', '699001122', 'Mobilier de bureau', 'MARITIME', 10, 3000000, '3.4', 'Douala · Port', 'DEDOUANEMENT', 'PAYE', null, 25, null, null],
            ['FL-9530-CMR', '699412188', 'Accessoires mode', 'AERIEN', 1, 150000, '6.0', 'Douala · Akwa', 'RETIRE', 'PAYE', null, 26, 20, 14],
            ['FL-7702-CMR', '678340921', 'Linge de maison', 'AERIEN', 2, 180000, '12.0', 'Douala · Akwa', 'RETIRE', 'PAYE', null, 12, 4, 1.3],
            ['FL-8120-CMR', '677554433', 'Accessoires téléphone', 'AERIEN', 1, 120000, '4.5', 'Douala · Akwa', 'RETIRE', 'PAYE', null, 11, 3, 0.12],
            ['FL-6120-CMR', '677554433', 'Petit électroménager', 'AERIEN', 1, 220000, '7.0', 'Douala · Akwa', 'RETIRE', 'PAYE', null, 22, 11, 10],
        ];

        $parametres = DB::table('parametres')->first();
        $villesChine = DB::table('adresse_chine')->pluck('ville', 'fret');

        foreach ($lignes as [$code, $telephone, $description, $fret, $cartons, $valeur, $quantite, $agence, $statut, $paiement, $annonce, $cree, $pret, $retire]) {
            $aerien = $fret === 'AERIEN';
            $calcul = CalculFret::calculer(
                $quantite,
                $aerien ? $parametres->minimum_aerien : $parametres->minimum_maritime,
                $aerien ? $parametres->tarif_aerien : $parametres->tarif_maritime,
            );
            $agentChine = $aerien ? 'chine.aerien@fly-logistics.cm' : 'chine.maritime@fly-logistics.cm';
            $creeLe = $this->ilYA($cree);

            $colisId = DB::table('colis')->insertGetId([
                'code' => $code,
                'client_id' => $this->clients[$telephone],
                'annonce_id' => $annonce ? $this->annonces[$annonce] : null,
                'description' => $description,
                'fret' => $fret,
                'cartons' => $cartons,
                'valeur_declaree' => $valeur,
                'quantite' => $calcul['quantite'],
                'quantite_facturee' => $calcul['quantiteFacturee'],
                'tarif_applique' => $calcul['tarif'],
                'montant' => $calcul['montant'],
                'agence_retrait_id' => $this->agences[$agence],
                'statut' => $statut,
                'statut_paiement' => $paiement,
                'pret_depuis' => $pret !== null ? $this->ilYA($pret) : null,
                'cree_par_admin_id' => $this->admins[$agentChine]['id'],
                'cree_le' => $creeLe,
                'modifie_le' => $this->maintenant,
            ]);
            $this->colis[$code] = ['id' => $colisId, 'client_id' => $this->clients[$telephone], 'montant' => $calcul['montant']];

            // Historique : une ligne par étape franchie. Chine : agent Chine ; Cameroun : admin de l'agence de retrait.
            $derniere = null;
            foreach (array_slice(self::ETAPES, 0, array_search($statut, self::ETAPES, true) + 1) as $rang => $etape) {
                $lieu = match ($etape) {
                    'RECU_CHINE' => 'Entrepôt '.$villesChine[$fret],
                    'EN_TRANSIT' => $aerien ? 'Vol Guangzhou → Douala' : 'Navire au départ de Ningbo',
                    'DEDOUANEMENT' => $aerien ? 'Aéroport de Douala' : 'Port de Douala',
                    default => 'Agence '.$agence,
                };
                $date = match ($etape) {
                    'PRET_RETRAIT' => $this->ilYA($pret),
                    'RETIRE' => $this->ilYA($retire),
                    default => $creeLe->addDays($rang * ($aerien ? 2 : 10)),
                };
                $admin = $this->admins[match (true) {
                    in_array($etape, ['RECU_CHINE', 'EN_TRANSIT'], true) => $agentChine,
                    $agence === 'Yaoundé · Mvan' => 'yaounde@fly-logistics.cm',
                    default => 'douala@fly-logistics.cm',
                }];

                DB::table('historique_colis')->insert([
                    'colis_id' => $colisId,
                    'statut' => $etape,
                    'lieu' => $lieu,
                    'date' => $date,
                    'admin_id' => $admin['id'],
                    'agence_id' => $admin['agence_id'],
                    'whatsapp_propose' => true,
                ]);

                if ($derniere === null || $date->greaterThan($derniere['date'])) {
                    $derniere = ['lieu' => $lieu, 'date' => $date];
                }
            }

            // Position actuelle et dernière modification = dernière étape
            DB::table('colis')->where('id', $colisId)->update(['position' => $derniere['lieu'], 'modifie_le' => $derniere['date']]);
        }

        // Arrivée estimée pour les colis encore en route
        foreach (['FL-4410-CMR' => 14, 'FL-6309-CMR' => 14, 'FL-7790-CMR' => 2] as $code => $jours) {
            DB::table('colis')->where('code', $code)->update(['arrivee_estimee' => $this->maintenant->addDays($jours)->toDateString()]);
        }
    }

    /**
     * Remises au guichet des colis retirés (FL-8120-CMR retiré par un tiers).
     */
    private function remises(): void
    {
        $retraits = ['FL-9530-CMR' => 14, 'FL-7702-CMR' => 1.3, 'FL-8120-CMR' => 0.12, 'FL-6120-CMR' => 10];
        $admin = $this->admins['douala@fly-logistics.cm'];

        foreach ($retraits as $code => $jours) {
            $parTiers = $code === 'FL-8120-CMR';
            DB::table('remise')->insert([
                'colis_id' => $this->colis[$code]['id'],
                'admin_id' => $admin['id'],
                'agence_id' => DB::table('colis')->where('code', $code)->value('agence_retrait_id'),
                'date' => $this->ilYA($jours),
                'jours_stockage' => 0,
                'frais_stockage' => 0,
                'stockage_mode' => 'AUCUN',
                'cartons_verifies' => true,
                'piece_identite_verifiee' => true,
                'par_tiers' => $parTiers,
                'tiers_nom' => $parTiers ? 'Arlette Nkodo' : null,
                'tiers_telephone' => $parTiers ? '699554411' : null,
            ]);
        }
    }

    /**
     * Preuves de paiement (fichiers fictifs : pas d'image réelle derrière).
     * PP-480 est déjà validée ; sa référence est réutilisée par PP-500 (cas de doublon à bloquer).
     */
    private function preuves(): void
    {
        $lignes = [
            ['PP-480', 'FL-4410-CMR', 'MTN_MOMO', 'MP260930.1122.K0091', '699412188', 'VALIDEE', 'demo/preuves/PP-480.jpg', 'capture_momo_4410.jpg', 'image/jpeg', 1450000, 7200],
            ['PP-501', 'FL-9842-CMR', 'ORANGE_MONEY', 'PP261004.0941.A7731', '699412188', 'EN_ATTENTE', 'demo/preuves/PP-501.jpg', 'recu_orange_money_58500.jpg', 'image/jpeg', 1887000, 8],
            ['PP-500', 'FL-4987-CMR', 'MTN_MOMO', 'MP260930.1122.K0091', '670552109', 'EN_ATTENTE', 'demo/preuves/PP-500.jpg', 'IMG_2231.jpg', 'image/jpeg', 2516000, 22],
            ['PP-499', 'FL-3920-CMR', 'ORANGE_MONEY', 'PP261004.0832.B1209', '677901452', 'EN_ATTENTE', 'demo/preuves/PP-499.png', 'capture_om.png', 'image/png', 943000, 60],
            ['PP-498', 'FL-7314-CMR', 'MTN_MOMO', 'MP261004.0712.C5520', '677123390', 'EN_ATTENTE', 'demo/preuves/PP-498.jpg', 'momo.jpg', 'image/jpeg', 1153000, 120],
            ['PP-497', 'FL-7790-CMR', 'ORANGE_MONEY', 'PP261004.0605.D7781', '655443322', 'EN_ATTENTE', 'demo/preuves/PP-497.jpg', 'paiement.jpg', 'image/jpeg', 1363000, 180],
        ];
        $admin = $this->admins['douala@fly-logistics.cm'];

        foreach ($lignes as [$code, $colis, $operateur, $reference, $payeur, $statut, $chemin, $nom, $type, $taille, $minutes]) {
            $envoyeLe = $this->maintenant->subMinutes($minutes);
            $fichierId = DB::table('fichier')->insertGetId([
                'chemin' => $chemin, 'nom_origine' => $nom, 'type_mime' => $type, 'taille' => $taille, 'depose_le' => $envoyeLe,
            ]);

            DB::table('preuve_paiement')->insert([
                'code' => $code,
                'colis_id' => $this->colis[$colis]['id'],
                'client_id' => $this->colis[$colis]['client_id'],
                'objet' => 'FRET',
                'operateur' => $operateur,
                'reference' => $reference,
                'numero_payeur' => $payeur,
                'montant_attendu' => $this->colis[$colis]['montant'],
                'fichier_id' => $fichierId,
                'statut' => $statut,
                'traite_par_admin_id' => $statut === 'VALIDEE' ? $admin['id'] : null,
                'traite_le' => $statut === 'VALIDEE' ? $envoyeLe->addMinutes(30) : null,
                'envoye_le' => $envoyeLe,
            ]);
        }
    }

    private function litiges(): void
    {
        $admin = $this->admins['douala@fly-logistics.cm'];
        $lignes = [
            ['LT-016', 'FL-9530-CMR', 'ENDOMMAGE', 'Le carton est arrivé écrasé, deux sacs ont la fermeture cassée.', 'CLIENT', 'OUVERT', 3, null, null, null],
            ['LT-015', 'FL-5201-CMR', 'MANQUANT', 'J’avais commandé 12 paires, je n’en ai reçu que 10.', 'CLIENT', 'OUVERT', 26, null, null, null],
            ['LT-014', 'FL-7702-CMR', 'ENDOMMAGE', 'Carton 1 ouvert à l’arrivée au guichet, coin déchiré. Le client a pris le colis.', 'GUICHET', 'EN_COURS', 30, null, null, null],
            ['LT-011', 'FL-6120-CMR', 'RETARD', 'Mon colis aérien a mis 12 jours au lieu de 7.', 'CLIENT', 'RESOLU', 216, 'GESTE_COMMERCIAL', 5000, 'Remise de 5 000 FCFA sur le prochain envoi.'],
        ];
        $litiges = [];

        foreach ($lignes as [$code, $colis, $type, $description, $source, $statut, $heures, $resolution, $montant, $message]) {
            $resolu = $statut === 'RESOLU';
            $litiges[$code] = DB::table('litige')->insertGetId([
                'code' => $code,
                'colis_id' => $this->colis[$colis]['id'],
                'client_id' => $this->colis[$colis]['client_id'],
                'type' => $type,
                'description' => $description,
                'source' => $source,
                'ouvert_par_admin_id' => $source === 'GUICHET' ? $admin['id'] : null,
                'statut' => $statut,
                'ouvert_le' => $this->maintenant->subHours($heures),
                'resolution_type' => $resolution,
                'resolution_montant' => $montant,
                'resolution_message' => $message,
                'resolu_par_admin_id' => $resolu ? $admin['id'] : null,
                'resolu_le' => $resolu ? $this->maintenant->subDays(7) : null,
            ]);
        }

        $photos = [
            ['LT-016', 'demo/litiges/LT-016-1.jpg', 'carton_ecrase.jpg', 1210000, 3],
            ['LT-016', 'demo/litiges/LT-016-2.jpg', 'sac_1.jpg', 980000, 3],
            ['LT-015', 'demo/litiges/LT-015-1.jpg', 'contenu_carton.jpg', 1530000, 26],
            ['LT-014', 'demo/litiges/LT-014-1.jpg', 'guichet_1.jpg', 1120000, 30],
            ['LT-014', 'demo/litiges/LT-014-2.jpg', 'guichet_2.jpg', 1040000, 30],
            ['LT-014', 'demo/litiges/LT-014-3.jpg', 'etiquette.jpg', 760000, 30],
        ];

        foreach ($photos as [$litige, $chemin, $nom, $taille, $heures]) {
            $fichierId = DB::table('fichier')->insertGetId([
                'chemin' => $chemin, 'nom_origine' => $nom, 'type_mime' => 'image/jpeg', 'taille' => $taille, 'depose_le' => $this->maintenant->subHours($heures),
            ]);
            DB::table('litige_photo')->insert(['litige_id' => $litiges[$litige], 'fichier_id' => $fichierId]);
        }

        $messages = [
            ['LT-014', 'douala@fly-logistics.cm', 'Pris en charge.', 28],
            ['LT-014', 'chine.aerien@fly-logistics.cm', 'Photo de réception à Guangzhou : le carton était intact au départ. Dommage pendant le transport.', 20],
            ['LT-011', 'douala@fly-logistics.cm', 'Retard confirmé (vol reporté).', 192],
        ];

        foreach ($messages as [$litige, $email, $texte, $heures]) {
            DB::table('litige_message')->insert([
                'litige_id' => $litiges[$litige],
                'admin_id' => $this->admins[$email]['id'],
                'agence_id' => $this->admins[$email]['agence_id'],
                'texte' => $texte,
                'date' => $this->maintenant->subHours($heures),
            ]);
        }
    }

    /**
     * Les prochains codes continuent après ceux de la démo : CL-0746, AN-122, PP-502, LT-017.
     */
    private function compteurs(): void
    {
        DB::table('compteur')->insert([
            ['nom' => 'CLIENT', 'valeur' => 745],
            ['nom' => 'ANNONCE', 'valeur' => 121],
            ['nom' => 'PREUVE', 'valeur' => 501],
            ['nom' => 'LITIGE', 'valeur' => 16],
        ]);
    }

    /**
     * Moment situé « jours » jours avant maintenant (accepte les fractions : 1.3 jour, 0.12 jour).
     */
    private function ilYA(int|float $jours): CarbonImmutable
    {
        return $this->maintenant->subSeconds((int) round($jours * 86400));
    }
}
