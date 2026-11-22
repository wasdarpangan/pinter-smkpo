<?php

namespace App\Services\Privacy;

use App\Models\CourseUser;
use App\Models\LogActivity;
use App\Models\Sharing;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserConsent;
use App\Services\Otp\OtpService;
use App\Services\Upload\PrivateUploadFile;
use App\Support\UserRolePolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Penghapusan data pribadi akun. Data disimpan selama pengguna terdaftar
 * (termasuk "Tidak Aktif"). Dua jalur:
 *
 * - anonymize(): "Hapus" oleh admin di Manajemen User. Baris akun dan log
 *   aktivitasnya tetap ada untuk jejak audit, data pribadinya dihapus.
 * - erase(): hard-delete untuk akun yang belum pernah aktif, yaitu pembatalan
 *   registrasi oleh peserta dan registrasi "Pengajuan" yang kedaluwarsa.
 *
 * erase() menghapus data berikut:
 *
 * - file surat tugas, foto profil, dan lampiran tiket milik user, baik di disk
 *   private maupun di disk public (file lama yang belum dipindah);
 * - log aktivitas, yang tidak punya foreign key;
 * - tiket dan sertifikat/keikutsertaan pelatihan (course_users) milik user.
 *   Data turunan course_users (jawaban, histori, survei, konten) serta
 *   komentar/like ikut terhapus lewat foreign key cascade di PostgreSQL;
 * - kode OTP aktif (termasuk mirror Redis).
 *
 * Log kunjungan (visits) tidak dihapus per user karena memang tidak terhubung
 * ke user: visitor_id bertipe bigint (ID user berupa UUID) dan selalu kosong,
 * sebab visitor()->visit() berjalan di constructor HomeController sebelum sesi
 * dimulai. Sejak isi request dan header tidak lagi disimpan (AppServiceProvider),
 * baris visits hanya berisi url, ip, dan data browser tanpa identitas user.
 *
 * Tiket yang pernah ditangani dan dokumen sharing yang diunggah user (Admin)
 * tetap ada, penangan/pengunggahnya dikosongkan.
 */
class UserDataEraser
{
    public function erase(User $user): void
    {
        $files = $this->filesOf($user);

        $this->invalidateOtp($user);

        DB::transaction(function () use ($user) {
            Ticket::where('admin_id', $user->id)->update(['admin_id' => null]);
            Sharing::where('user_id', $user->id)->update(['user_id' => null]);

            Ticket::where('user_id', $user->id)->delete();
            CourseUser::where('user_id', $user->id)->delete();
            LogActivity::where('user_id', $user->id)->delete();
            UserConsent::where('user_id', $user->id)->delete();

            $user->delete();
        });

        // Only after the commit: a rolled back delete must not lose the files.
        foreach ($files as $path) {
            $this->deleteFile($path);
        }
    }

    /**
     * "Hapus + Anonimkan": the row stays (status Dihapus, deleted_at set) so the
     * activity log keeps pointing to it, but nothing in it identifies the person
     * any more and email/NIK/WhatsApp number are free to register again.
     * Certificates, learning data and tickets of the user are deleted; the IP and
     * browser in the user's activity log and consent history are cleared.
     */
    public function anonymize(User $user): void
    {
        $files = $this->filesOf($user);
        $formerName = (string) $user->name;

        $this->invalidateOtp($user);

        DB::transaction(function () use ($user, $formerName) {
            Ticket::where('user_id', $user->id)->delete();
            CourseUser::where('user_id', $user->id)->delete();
            LogActivity::where('user_id', $user->id)->update(['ip' => '', 'agent' => null]);
            UserConsent::where('user_id', $user->id)->update(['ip' => null, 'user_agent' => null]);
            $this->removeNameFromLegacyLogs($user, $formerName);

            $user->forceFill([
                'name' => 'Pengguna terhapus',
                'email' => 'deleted-'.$user->id.'@invalid.local',
                'nik' => null,
                'phone_number' => null,
                'address' => null,
                'company_name' => null,
                'position' => null,
                'nip' => null,
                'type_detail' => null,
                'profile_photo_path' => null,
                'file_letter_assignment' => null,
                'email_verified_at' => null,
                'phone_number_verified_at' => null,
                'password' => Hash::make(bin2hex(random_bytes(32))),
                'remember_token' => null,
                // Ends every session that is still open on this account.
                'session_version' => (int) $user->session_version + 1,
                'status' => UserRolePolicy::STATUS_DELETED,
                'deleted_at' => now(),
            ])->save();
        });

        foreach ($files as $path) {
            $this->deleteFile($path);
        }
    }

    /**
     * Admin log subjects written before log entries used account ids, with the
     * name of the target account at the end (exact prefixes from the old code).
     */
    private const LEGACY_LOG_PREFIXES = [
        'Menambah data pengguna ',
        'Mengubah data pengguna ',
        'Melakukan manual verifikasi diterima user >> ',
        'Melakukan manual verifikasi ditolak user >> ',
        'Melakukan by pass login User >> ',
    ];

    /**
     * Replaces the deleted user's name in those legacy subjects. Only exact
     * "<prefix><name>" subjects match (never LIKE '%name%'). When another account
     * has the same name the entry cannot be attributed safely, so the name is
     * replaced by a neutral marker instead of this account's id.
     */
    private function removeNameFromLegacyLogs(User $user, string $name): void
    {
        if (trim($name) === '') {
            return;
        }

        $nameIsShared = User::where('name', $name)->where('id', '!=', $user->id)->exists();
        $replacement = $nameIsShared ? '[nama dihapus]' : $user->id;

        foreach (self::LEGACY_LOG_PREFIXES as $prefix) {
            LogActivity::where('subject', $prefix.$name)->update(['subject' => $prefix.$replacement]);
        }
    }

    private function invalidateOtp(User $user): void
    {
        if (!empty($user->otp_hash) || !empty($user->otp_purpose)) {
            app(OtpService::class)->invalidate($user);
        }
    }

    /**
     * The account is already gone at this point, so a file that cannot be
     * deleted is logged (path only, server-generated UUID name, no personal data)
     * for manual cleanup instead of being silently left behind.
     */
    private function deleteFile(string $path): void
    {
        try {
            // Private disk and, for files not yet moved by uploads:make-private, the public disk.
            if (!app(PrivateUploadFile::class)->delete($path)) {
                Log::warning('UserDataEraser: file pengguna yang dihapus gagal dihapus dari storage, hapus manual.', ['path' => $path]);
            }
        } catch (\Throwable $e) {
            Log::warning('UserDataEraser: file pengguna yang dihapus gagal dihapus dari storage, hapus manual.', ['path' => $path, 'error' => get_class($e)]);
        }
    }

    private function filesOf(User $user): array
    {
        $files = [$user->file_letter_assignment];

        if (!empty($user->profile_photo_path)) {
            // Stored as the bare filename (HomeController::profile).
            $files[] = app(PrivateUploadFile::class)->profilePath($user->profile_photo_path);
        }

        $tickets = Ticket::where('user_id', $user->id)->whereNotNull('file_support')->pluck('file_support')->all();

        return array_values(array_unique(array_filter(array_merge($files, $tickets), fn ($path) => is_string($path) && $path !== '')));
    }
}
