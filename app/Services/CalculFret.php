<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Prix du fret : quantité facturée (au moins le minimum) × tarif, arrondi à la centaine SUPÉRIEURE.
 * Calcul exact (jamais de float) : 14,2 kg × 4 120 = 58 504 → 58 600 FCFA. C'est ce calcul qui fait foi.
 *
 * Les quantités sont des kg (aérien) ou des m³ (maritime), à 3 décimales arrondies au plus proche.
 */
class CalculFret
{
    /**
     * @param  string|int  $quantite  quantité mesurée, ex. "14.2" ou "14,2"
     * @param  string|int  $minimum  quantité minimum facturée pour ce fret, ex. "1.000"
     * @param  int  $tarif  FCFA par kg ou par m³
     * @return array{quantite: string, quantiteFacturee: string, tarif: int, montant: int}
     */
    public static function calculer(string|int $quantite, string|int $minimum, int $tarif): array
    {
        $quantiteMilliemes = self::versMilliemes($quantite);
        $factureeMilliemes = max($quantiteMilliemes, self::versMilliemes($minimum));

        // montant = ⌈ facturée × tarif / 100 ⌉ × 100, en entiers (facturée en millièmes)
        $montant = intdiv($factureeMilliemes * $tarif + 99_999, 100_000) * 100;

        return [
            'quantite' => self::versDecimal($quantiteMilliemes),
            'quantiteFacturee' => self::versDecimal($factureeMilliemes),
            'tarif' => $tarif,
            'montant' => $montant,
        ];
    }

    /**
     * "14.2" → 14200 (arrondi au millième le plus proche, comme setScale(3, HALF_UP)).
     */
    private static function versMilliemes(string|int $valeur): int
    {
        $texte = str_replace(',', '.', trim((string) $valeur));

        if (! preg_match('/^\d+(\.\d+)?$/', $texte)) {
            throw new InvalidArgumentException("Quantité invalide : {$valeur}");
        }

        return (int) bcadd(bcmul($texte, '1000', 1), '0.5', 0);
    }

    /**
     * 14200 → "14.200"
     */
    private static function versDecimal(int $milliemes): string
    {
        return intdiv($milliemes, 1000).'.'.str_pad((string) ($milliemes % 1000), 3, '0', STR_PAD_LEFT);
    }
}
