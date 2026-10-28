<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Syarat & Ketentuan dan Kebijakan Privasi
    |--------------------------------------------------------------------------
    |
    | Teks keduanya ada di resources/views/legal. Setiap perubahan isi teks
    | WAJIB menaikkan "version": semua pengguna (termasuk Admin/Super Admin)
    | yang tercatat menyetujui versi lain diminta menyetujui ulang setelah
    | login (lihat App\Http\Middleware\AuthSession).
    |
    */
    'terms' => [
        'version' => '1.0',
        'effective_date' => '2026-11-03',
    ],

    /*
    | Registrasi yang berhenti di status "Pengajuan" dihapus beserta seluruh
    | datanya setelah melewati jumlah hari ini (tanpa cron, lihat
    | App\Services\Privacy\PendingRegistrationPurger).
    */
    'pending_registration_retention_days' => 30,

    /*
    | IP dan user agent pada log kunjungan (visits) dikosongkan setelah jumlah
    | hari ini, ikut pembersihan harian di atas (VisitLogAnonymizer).
    */
    'visit_log_retention_days' => 30,
];
