<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Retensi file milik data yang dihapus
    |--------------------------------------------------------------------------
    |
    | File materi, gambar pelatihan/submateri, file Informasi SMKPO, lampiran
    | tiket, serta file di karantina (storage/app/trash) dihapus permanen
    | setelah jumlah hari ini sejak datanya dihapus / sejak masuk karantina.
    | Background dan spesimen TTD sertifikat tidak dihapus selama pelatihannya
    | punya sertifikat yang sudah terbit. Lihat App\Services\Storage\DeletedFilePurger
    | dan `php artisan files:purge-deleted`.
    |
    */
    'file_purge_after_days' => (int) env('FILE_PURGE_AFTER_DAYS', 30),

    // Batas jumlah file yang diproses per pemicu harian otomatis (setelah response terkirim).
    'purge_batch_size' => 100,
];
