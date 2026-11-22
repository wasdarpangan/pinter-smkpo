<?php

namespace App\Console\Commands;

use App\Services\Storage\DeletedFilePurger;
use App\Services\Upload\UploadPolicy;
use Illuminate\Console\Command;

/**
 * Report, or with --force delete for good, the files of data deleted more than
 * FILE_PURGE_AFTER_DAYS ago and the quarantined files of that age. See
 * App\Services\Storage\DeletedFilePurger for what is kept. The same purge also
 * runs once a day by itself (first visit of the landing/login page).
 */
class PurgeDeletedFiles extends Command
{
    protected $signature = 'files:purge-deleted
        {--force : Hapus/pindahkan file (tanpa opsi ini hanya laporan)}
        {--limit= : Batas jumlah file yang diproses (default tanpa batas)}';

    protected $description = 'Hapus permanen file milik data yang sudah dihapus lebih dari FILE_PURGE_AFTER_DAYS hari';

    private const STATUS = [
        'would_delete' => 'Akan dihapus',
        'would_block' => 'Akan dipindah ke karantina (URL publik diblokir)',
        'deleted' => 'Dihapus',
        'blocked' => 'Dipindah ke karantina',
        'kept_certificate' => 'Disimpan (sertifikat sudah terbit)',
        'kept_in_use' => 'Disimpan (masih dipakai data aktif)',
        'failed' => 'Gagal',
    ];

    public function handle(DeletedFilePurger $purger): int
    {
        $force = (bool) $this->option('force');
        $limit = $this->option('limit');
        if ($limit !== null && (!ctype_digit((string) $limit) || (int) $limit < 1)) {
            $this->error('--limit harus angka lebih dari 0.');

            return self::INVALID;
        }

        $this->line('Masa simpan: '.DeletedFilePurger::retentionDays().' hari sejak data dihapus (FILE_PURGE_AFTER_DAYS).');

        $counts = array_fill_keys(array_keys(self::STATUS), 0);
        $bytes = 0;
        $summary = $purger->run($force, $limit === null ? null : (int) $limit, function (string $status, array $item) use (&$counts, &$bytes) {
            $counts[$status]++;
            if ($status === 'would_delete') {
                $bytes += $item['size'];
            }
            $line = (self::STATUS[$status] ?? $status).' ['.$item['label'].', dihapus '.$item['deleted_at'].', '.UploadPolicy::formatBytes((int) $item['size']).']: '.$item['path'];
            $status === 'failed' ? $this->error($line) : $this->line($line);
        });

        if (!$force) {
            $this->info($counts['would_delete'].' file akan dihapus ('.UploadPolicy::formatBytes($bytes).'), '
                .$counts['would_block'].' file akan dipindah ke karantina, '
                .$counts['kept_certificate'].' disimpan karena sertifikat sudah terbit, '
                .$counts['kept_in_use'].' disimpan karena masih dipakai. Jalankan ulang dengan --force setelah backup storage.');

            return self::SUCCESS;
        }

        $this->info('Dihapus: '.$summary['deleted'].' ('.UploadPolicy::formatBytes($summary['bytes']).'), dipindah ke karantina: '.$summary['blocked']
            .', disimpan (sertifikat): '.$summary['kept_certificate'].', disimpan (dipakai): '.$summary['kept_in_use'].', gagal: '.$summary['failed'].'.');
        if ($summary['backlog']) {
            $this->warn('Batas --limit tercapai; jalankan ulang untuk melanjutkan.');
        }

        return $summary['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
