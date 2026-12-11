<?php

use App\Models\Admin;
use App\Models\Client;

return [

    /*
    |--------------------------------------------------------------------------
    | Deux types de comptes
    |--------------------------------------------------------------------------
    |
    | « client » : numéro WhatsApp + mot de passe (table client).
    | « admin » : email + mot de passe (table admin).
    | Le mot de passe oublié passe par la table jeton_reinitialisation (MotDePasseService).
    |
    */

    'defaults' => [
        'guard' => 'client',
    ],

    'guards' => [
        'client' => [
            'driver' => 'session',
            'provider' => 'clients',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'clients' => [
            'driver' => 'eloquent',
            'model' => Client::class,
        ],
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
