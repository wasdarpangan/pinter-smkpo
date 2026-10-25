<?php

/*
|--------------------------------------------------------------------------
| Template pesan OTP
|--------------------------------------------------------------------------
|
| Dipakai oleh App\Services\Otp\OtpMessage (trans(..., 'id')), jadi tidak
| bergantung pada config('app.locale').
|
| Placeholder: :app, :otp, :minutes, :purpose, :domain, dan placeholder
| tambahan dari pemanggil (mis. :phone untuk notifikasi ganti nomor).
|
| Aturan format:
| - whatsapp : boleh memakai penanda *tebal* WhatsApp.
| - telegram : parse_mode 'None', jadi tanpa penanda apa pun.
| - sms      : tanpa penanda dan total maksimal 160 karakter (dijaga test).
| - subject email: TANPA kode, supaya kode tidak bocor di preview notifikasi.
|
*/

return [

    // Frasa tujuan OTP yang dipakai di dalam pesan.
    'purpose' => [
        'register_phone' => 'pendaftaran akun',
        'reset_password' => 'reset password',
        'change_phone' => 'mengganti nomor WhatsApp',
        'verify_email' => 'verifikasi email',
    ],

    'code' => [
        'whatsapp' => "*:otp* adalah kode verifikasi :app untuk :purpose.\nBerlaku :minutes menit. Jangan berikan kode ini kepada siapa pun, termasuk petugas.\nAbaikan pesan ini jika kamu tidak memintanya.",
        'telegram' => ":otp adalah kode verifikasi :app untuk :purpose.\nBerlaku :minutes menit. Jangan berikan kode ini kepada siapa pun, termasuk petugas.\nAbaikan pesan ini jika kamu tidak memintanya.",
        'sms' => ":otp adalah kode verifikasi :app untuk :purpose. Berlaku :minutes menit. Jangan berikan ke siapa pun.\n@:domain #:otp",
    ],

    'code_subject' => 'Kode verifikasi :app untuk :purpose',

    'notice' => [
        'phone_changed' => [
            'whatsapp' => "*:app*\n\nNomor WhatsApp akunmu baru saja diganti menjadi :phone. Jika kamu tidak melakukan ini, segera hubungi administrator.\n\nPesan ini otomatis, tidak perlu dibalas.",
            'telegram' => ":app\n\nNomor WhatsApp akunmu baru saja diganti menjadi :phone. Jika kamu tidak melakukan ini, segera hubungi administrator.\n\nPesan ini otomatis, tidak perlu dibalas.",
            'sms' => "Nomor WhatsApp akun :app baru saja diganti menjadi :phone. Jika bukan kamu, hubungi administrator.",
        ],
    ],

    'notice_subject' => [
        'phone_changed' => 'Nomor WhatsApp akun :app telah diganti',
    ],

];
