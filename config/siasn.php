<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SIASN (Sistem Informasi Aparatur Sipil Negara) API
    |--------------------------------------------------------------------------
    |
    | Kredensial dan base URL untuk integrasi API SIASN dari environment variables,
    | jangan pernah menuliskan kredensial langsung di source code.
    |
    | Super Admin dapat mengisi set yang sama di Pengaturan -> SIASN (username dan
    | password tersimpan terenkripsi). Isian Pengaturan dipakai bila username DAN
    | password di sana terisi; selain itu seluruh set diambil dari nilai di bawah.
    | Resolusinya ada di App\Services\Settings\AppCredentials::siasn().
    |
    */

    'base_url' => env('SIASN_BASE_URL', 'https://siasn.pom.go.id/'),

    'username' => env('SIASN_USERNAME'),

    'password' => env('SIASN_PASSWORD'),

];
