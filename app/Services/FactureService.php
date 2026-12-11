<?php

namespace App\Services;

use App\Models\AdresseChine;
use App\Models\Colis;
use App\Models\Parametres;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Facture PDF d'un colis, aux couleurs de Fly Logistics (logo, en-tête, détail du calcul, moyens de paiement).
 * Mise en page en Blade (resources/views/facture.blade.php), convertie en PDF par dompdf (police DejaVu Sans incluse).
 * Reprise de FactureService.java.
 */
class FactureService
{
    /**
     * Réponse HTTP : le PDF s'ouvre dans le navigateur (Facture-FL-4821-CMR.pdf).
     */
    public function reponse(Colis $colis): Response
    {
        $facture = $this->generer($colis);

        return response($facture['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$facture['nomFichier'].'"',
        ]);
    }

    /**
     * @return array{nomFichier: string, pdf: string}
     */
    public function generer(Colis $colis): array
    {
        $html = view('facture', $this->donneesVue($colis))->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4');
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        // Pied de page sur chaque page : « Fly Logistics · Facture FL-… · page 1 / 1 »
        $canvas = $dompdf->getCanvas();
        $police = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $texte = "Fly Logistics · Facture {$colis->code} · page {PAGE_NUM} / {PAGE_COUNT}";
        $largeur = $dompdf->getFontMetrics()->getTextWidth(str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], '0', $texte), $police, 8);
        $canvas->page_text(($canvas->get_width() - $largeur) / 2, $canvas->get_height() - 34, $texte, $police, 8, [0.61, 0.64, 0.69]);

        return ['nomFichier' => "Facture-{$colis->code}.pdf", 'pdf' => $dompdf->output()];
    }

    /**
     * Données de la vue « facture » : montant brut, arrondi, minimum, unité (kg, pièce ou m³), colis spécial.
     *
     * @return array<string, mixed>
     */
    public function donneesVue(Colis $colis): array
    {
        $colis->loadMissing(['client', 'agenceRetrait']);
        $parametres = Parametres::charger();
        $aerien = $colis->fret === 'AERIEN';

        // Montant brut = facturée × tarif, arrondi à l'unité supérieure (en millièmes, sans flottant)
        $factureeMilliemes = (int) bcmul($colis->quantite_facturee, '1000', 0);
        $brut = intdiv($factureeMilliemes * $colis->tarif_applique + 999, 1000);

        return [
            'colis' => $colis,
            'client' => $colis->client,
            'agence' => $colis->agenceRetrait,
            'parametres' => $parametres,
            'logo' => self::logo(),
            'villeChine' => AdresseChine::where('fret', $colis->fret)->value('ville') ?? 'Chine',
            'emiseLe' => $colis->cree_le->timezone('Africa/Douala')->locale('fr')->translatedFormat('j F Y'),
            'unite' => Colis::libelleUnite($colis->uniteFacturee()),
            'uniteQuantite' => Colis::libelleUnite($colis->uniteFacturee(), bccomp($colis->quantite_facturee, '1', 3) > 0),
            'typeFret' => ($aerien ? 'Fret aérien' : 'Fret maritime groupage').($colis->special ? ' · colis spécial' : ''),
            'paye' => $colis->statut_paiement === 'PAYE',
            'enVerification' => $colis->statut_paiement === 'PREUVE_ENVOYEE',
            'brut' => $brut,
            'arrondi' => $colis->montant - $brut,
            'minimum' => bccomp($colis->quantite_facturee, $colis->quantite, 3) > 0,
        ];

    }

    /** 1234567 → « 1 234 567 FCFA » (espaces insécables) */
    public static function fcfa(int $montant): string
    {
        return number_format($montant, 0, ',', "\u{00A0}")."\u{00A0}FCFA";
    }

    /** "14.200" → « 14,2 » */
    public static function quantite(string $quantite): string
    {
        return str_replace('.', ',', rtrim(rtrim($quantite, '0'), '.'));
    }

    /** 699412188 → « 699 41 21 88 » */
    public static function telephone(?string $numero): string
    {
        if ($numero === null || strlen($numero) !== 9) {
            return (string) $numero;
        }

        return substr($numero, 0, 3).' '.substr($numero, 3, 2).' '.substr($numero, 5, 2).' '.substr($numero, 7);
    }

    /**
     * Logo en data URI. dompdf a besoin de l'extension gd pour les PNG transparents : sans elle, pas de logo.
     */
    private static function logo(): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents(resource_path('images/logo-facture.png')));
    }
}
