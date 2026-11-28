<?php

/*
|--------------------------------------------------------------------------
| Rate limits for public lookup endpoints
|--------------------------------------------------------------------------
|
| These registration helpers call external services (SIASN, WhatsApp
| gateway, Telegram) with the application's own credentials, so they are
| limited per client IP. Values are requests per minute and can be raised
| per environment in .env, e.g. when many participants register from the
| same office network (one shared IP).
|
*/

return [
    'siasn_employee_lookup' => (int) env('RATE_LIMIT_SIASN_LOOKUP_PER_MINUTE', 10),
    'whatsapp_number_check' => (int) env('RATE_LIMIT_WHATSAPP_CHECK_PER_MINUTE', 10),
    'telegram_chat_check' => (int) env('RATE_LIMIT_TELEGRAM_CHECK_PER_MINUTE', 10),

    // OTP endpoints. Sending is limited per participant/phone and per IP;
    // verification is limited per IP. The per-code attempt limit lives in OtpService.
    // The per-IP limit also covers the registration form submit, so raise it
    // when many participants register from one office network.
    'otp_send_per_hour' => (int) env('RATE_LIMIT_OTP_SEND_PER_HOUR') ?: 5,
    'otp_send_per_hour_per_ip' => (int) env('RATE_LIMIT_OTP_SEND_PER_HOUR_PER_IP') ?: 30,
    'otp_verify_per_minute' => (int) env('RATE_LIMIT_OTP_VERIFY_PER_MINUTE') ?: 10,

    // Search/filter requests on list pages, per logged-in account (per IP when
    // there is no session). Opening a page or paging without a filter is not counted.
    'search_per_minute' => (int) env('RATE_LIMIT_SEARCH_PER_MINUTE') ?: 60,

    // Public landing page ("/"), per IP. Kept loose because many visitors can
    // share one office network; it only stops a single client hammering the page.
    'landing_per_minute' => (int) env('RATE_LIMIT_LANDING_PER_MINUTE') ?: 120,

    // Login form submit (POST /login), per minute. The first limit applies to one
    // username (email/No WA) from one IP and stops password guessing on an account;
    // the second applies to all logins from one IP. Raise the per-IP limit when many
    // participants log in at the same time from one office network.
    'login_per_minute' => (int) env('RATE_LIMIT_LOGIN_PER_MINUTE') ?: 5,
    'login_per_minute_per_ip' => (int) env('RATE_LIMIT_LOGIN_PER_MINUTE_PER_IP') ?: 60,

    // Password confirmation before Super Admin saves or clears the SMTP/WatZap/SIASN
    // credentials in Pengaturan: failed attempts per account per 15 minutes.
    'credential_confirm_per_15_minutes' => (int) env('RATE_LIMIT_CREDENTIAL_CONFIRM_PER_15_MINUTES') ?: 5,

    // "Tes koneksi" in Pengaturan -> SIASN (a login attempt to the SIASN gateway),
    // per Super Admin account per minute.
    'siasn_connection_test_per_minute' => (int) env('RATE_LIMIT_SIASN_CONNECTION_TEST_PER_MINUTE') ?: 5,

    // "Cek koneksi" in Pengaturan -> Status Cache (a ping to each configured Redis),
    // per Super Admin account per minute.
    'cache_check_per_minute' => (int) env('RATE_LIMIT_CACHE_CHECK_PER_MINUTE') ?: 5,
];
