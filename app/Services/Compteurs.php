<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Codes lisibles qui se suivent : CL-0746, AN-122, PP-502, LT-017 (remplace les séquences PostgreSQL).
 * Un compteur n'est jamais remis à zéro.
 */
class Compteurs
{
    /**
     * Réserve et renvoie le numéro suivant du compteur (CLIENT, ANNONCE, PREUVE ou LITIGE).
     */
    public static function suivant(string $nom): int
    {
        return DB::transaction(function () use ($nom): int {
            DB::table('compteur')->insertOrIgnore(['nom' => $nom, 'valeur' => 0]);
            DB::table('compteur')->where('nom', $nom)->increment('valeur');

            return (int) DB::table('compteur')->where('nom', $nom)->value('valeur');
        });
    }

    /** CL-0746 */
    public static function codeClient(): string
    {
        return sprintf('CL-%04d', self::suivant('CLIENT'));
    }
}
