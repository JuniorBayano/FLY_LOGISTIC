<?php

namespace App\Services;

use App\Models\Colis;
use App\Models\Parametres;
use Carbon\CarbonInterface;

/**
 * Frais de stockage d'un colis qui attend à l'agence : gratuit X jours, puis un prix par jour. Reprise de Stockage.java.
 */
class Stockage
{
    /** Jours entiers écoulés depuis l'arrivée à l'agence (0 si le colis n'y est pas). */
    public static function joursEnAgence(Colis $colis, CarbonInterface $maintenant): int
    {
        if ($colis->statut !== 'PRET_RETRAIT' || $colis->pret_depuis === null) {
            return 0;
        }

        return max(0, intdiv($maintenant->getTimestamp() - $colis->pret_depuis->getTimestamp(), 86_400));
    }

    /** Jours facturés : ceux qui dépassent la période gratuite. */
    public static function joursPayants(Colis $colis, Parametres $parametres, CarbonInterface $maintenant): int
    {
        return max(0, self::joursEnAgence($colis, $maintenant) - $parametres->jours_gratuits);
    }

    public static function frais(Colis $colis, Parametres $parametres, CarbonInterface $maintenant): int
    {
        return self::joursPayants($colis, $parametres, $maintenant) * $parametres->stockage_par_jour;
    }
}
