<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram (OTP channel for non-production only)
    |--------------------------------------------------------------------------
    |
    | Read through config() - never with env() in helpers - so the values are
    | still available after `php artisan config:cache`. Empty credentials disable
    | the channel. See getOtpChannel() in app/Helpers/Other.php.
    |
    */

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
        'chat_id' => env('TELEGRAM_CHAT_ID', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Outbound HTTP timeout (WhatsApp, Telegram, SIASN)
    |--------------------------------------------------------------------------
    |
    | Seconds, applied by every curl call in app/ so a slow provider cannot hold
    | a worker forever. Overridable per environment in .env.
    |
    */

    'http' => [
        // `?:` instead of the env() default: an empty HTTP_TIMEOUT="" must fall back
        // too, because curl reads 0 as "no timeout" and a slow gateway would hang the request.
        'connect_timeout' => (int) env('HTTP_CONNECT_TIMEOUT') ?: 10,
        'timeout' => (int) env('HTTP_TIMEOUT') ?: 30,
    ],

];
