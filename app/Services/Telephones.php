<?php

namespace App\Services;

/**
 * Les numéros sont stockés sur 9 chiffres, sans l'indicatif +237 ni espaces.
 */
class Telephones
{
    /**
     * « +237 699 41 21 88 », « 237699412188 » et « 699412188 » donnent tous « 699412188 ».
     */
    public static function normaliser(?string $saisie): string
    {
        $chiffres = preg_replace('/\D/', '', $saisie ?? '');

        if (strlen($chiffres) === 12 && str_starts_with($chiffres, '237')) {
            $chiffres = substr($chiffres, 3);
        }

        return $chiffres;
    }
}
