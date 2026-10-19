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
];
