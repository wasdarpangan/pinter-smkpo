<?php

/*
|--------------------------------------------------------------------------
| OTP (one-time password) behaviour
|--------------------------------------------------------------------------
|
| Every env() read for OTP lives here so the values survive
| `php artisan config:cache`. Only an HMAC of the code is ever stored (see
| app/Services/Otp/OtpService.php).
|
*/

return [

    // How long an issued code stays valid, in seconds. The 60 second timer on the
    // confirmation page only gates the "resend" button in the UI.
    // `?:` keeps the default when the variable exists but is empty.
    'ttl' => (int) env('OTP_TTL_SECONDS') ?: 300,

    // Wrong codes accepted before the code is destroyed and a new one is required.
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS') ?: 5,

    // Minimum delay between two sends for the same user and purpose.
    'resend_cooldown' => (int) env('OTP_RESEND_COOLDOWN_SECONDS') ?: 60,

    // Key for the stored HMAC. Falls back to APP_KEY so existing deployments keep
    // working; set OTP_HMAC_KEY explicitly to rotate it independently. `?:` so an
    // empty OTP_HMAC_KEY="" falls back too.
    'hmac_key' => env('OTP_HMAC_KEY') ?: env('APP_KEY'),

];
