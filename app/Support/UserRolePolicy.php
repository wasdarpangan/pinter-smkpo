<?php

namespace App\Support;

use App\Models\Roles;
use App\Models\User;

/**
 * Siapa boleh mengelola akun siapa (Manajemen User). Satu tempat untuk semua
 * aksi, dipakai controller (wajib) dan tampilan (menyembunyikan tombol):
 *
 * - hanya Super Admin yang mengelola akun Admin/Super Admin dan memberi role Admin/Super Admin;
 * - Admin hanya mengelola akun Peserta;
 * - tidak ada yang mengubah role akunnya sendiri;
 * - Super Admin aktif terakhir tidak bisa diturunkan atau dinonaktifkan;
 * - role hanya dari tabel roles;
 * - "login sebagai" hanya ke akun Peserta.
 *
 * Aktor = akun yang sedang login (session id/role, diperbarui AuthSession setiap request).
 */
class UserRolePolicy
{
    public const SUPER_ADMIN = 'Super Admin';
    public const ADMIN = 'Admin';
    public const PARTICIPANT = 'Peserta';
    public const ADMIN_ROLES = [self::ADMIN, self::SUPER_ADMIN];

    // Account removed through "Hapus" (anonymised, kept for the audit trail).
    public const STATUS_DELETED = 'Dihapus';

    /**
     * Semua role yang sah, termasuk yang disembunyikan dari dropdown
     * (baris Super Admin di tabel roles bertanda deleted_at).
     */
    public static function validRoles(): array
    {
        return Roles::pluck('value')->unique()->values()->all();
    }

    /** Role yang boleh diberikan aktor ke akun lain. */
    public static function assignableRoles(?string $actorRole): array
    {
        if ($actorRole === self::SUPER_ADMIN) {
            return static::validRoles();
        }

        return $actorRole === self::ADMIN ? [self::PARTICIPANT] : [];
    }

    public static function isSelf(?string $actorId, User $target): bool
    {
        return (string) $actorId !== '' && $actorId === $target->id;
    }

    /** Mengubah, menonaktifkan, mengaktifkan, memverifikasi, menghapus akun lain: Super Admin semua akun, Admin hanya akun non-admin. */
    public static function canManage(?string $actorRole, User $target): bool
    {
        if ($actorRole === self::SUPER_ADMIN) {
            return true;
        }

        return $actorRole === self::ADMIN && !in_array($target->role, self::ADMIN_ROLES, true);
    }

    /** Membuka/menyimpan form ubah: akun yang boleh dikelola, atau akun sendiri (tanpa ganti role). */
    public static function canEdit(?string $actorRole, ?string $actorId, User $target): bool
    {
        return static::isSelf($actorId, $target) || static::canManage($actorRole, $target);
    }

    public static function canChangeRole(?string $actorRole, ?string $actorId, User $target, string $newRole): bool
    {
        if ($newRole === $target->role) {
            return true;
        }
        if (static::isSelf($actorId, $target)) {
            return false; // own role cannot be changed
        }
        if (!in_array($newRole, static::assignableRoles($actorRole), true) || !static::canManage($actorRole, $target)) {
            return false; // role not assignable by this actor, or target not manageable
        }

        return !static::isLastActiveSuperAdmin($target); // keep at least one active Super Admin
    }

    public static function canDeactivate(?string $actorRole, ?string $actorId, User $target): bool
    {
        return !static::isSelf($actorId, $target)
            && static::canManage($actorRole, $target)
            && !static::isLastActiveSuperAdmin($target);
    }

    /** "Hapus" (anonimkan): hanya akun Peserta milik orang lain; akun admin cukup dinonaktifkan. */
    public static function canDelete(?string $actorRole, ?string $actorId, User $target): bool
    {
        return !static::isSelf($actorId, $target)
            && !in_array($target->role, self::ADMIN_ROLES, true)
            && $target->status !== self::STATUS_DELETED
            && static::canManage($actorRole, $target);
    }

    /** "Login sebagai" hanya ke akun Peserta lain yang belum dihapus. */
    public static function canImpersonate(?string $actorId, User $target): bool
    {
        return !static::isSelf($actorId, $target)
            && $target->role === self::PARTICIPANT
            && $target->status !== self::STATUS_DELETED;
    }

    public static function isLastActiveSuperAdmin(User $target): bool
    {
        if ($target->role !== self::SUPER_ADMIN || $target->status !== 'Aktif' || !is_null($target->deleted_at)) {
            return false;
        }

        return User::where('role', self::SUPER_ADMIN)
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->where('id', '!=', $target->id)
            ->doesntExist();
    }
}
