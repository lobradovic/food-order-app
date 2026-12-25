<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Podaci o restoranu
    |--------------------------------------------------------------------------
    |
    | Prikazuju se kao prodavac na profakturi. Polja koja nisu popunjena
    | u .env fajlu se izostavljaju.
    |
    */

    'naziv' => env('RESTORAN_NAZIV', 'Restoran Pavle'),
    'adresa' => env('RESTORAN_ADRESA'),
    'pib' => env('RESTORAN_PIB'),
    'maticni_broj' => env('RESTORAN_MATICNI_BROJ'),
    'racun' => env('RESTORAN_RACUN'),
    'email' => env('RESTORAN_EMAIL'),

];
