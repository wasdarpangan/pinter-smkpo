<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SIASN (Sistem Informasi Aparatur Sipil Negara) API
    |--------------------------------------------------------------------------
    |
    | Kredensial dan base URL untuk integrasi API SIASN.
    | Nilai diambil dari environment variables — jangan pernah menuliskan
    | kredensial langsung di source code.
    |
    */

    'base_url' => env('SIASN_BASE_URL', 'https://siasn.pom.go.id/'),

    'username' => env('SIASN_USERNAME'),

    'password' => env('SIASN_PASSWORD'),

];
