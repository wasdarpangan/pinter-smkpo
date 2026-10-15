<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Gateway
    |--------------------------------------------------------------------------
    |
    | Token dan device id untuk layanan WhatsApp gateway.
    | Nilai diambil dari environment variables — jangan pernah menuliskan
    | token langsung di source code.
    |
    */

    'token' => env('WHATSAPP_TOKEN'),

    'api_key' => env('WATZAP_API_KEY'),

    'device_id' => env('WHATSAPP_DEVICE_ID'),

];
