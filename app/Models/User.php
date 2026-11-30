<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\Uuids;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, Uuids;

    protected $table = 'users';
    public $incrementing = false;
    protected $keyType = 'string';
    // role, status and session_version decide what an account may do and whether
    // its sessions stay valid. They are never filled from an array (create(),
    // fill(), update()): set them by explicit assignment after the access check,
    // e.g. $user->role = $role, or forceCreate()/forceFill() for trusted data.
    protected $guarded = ['role', 'status', 'session_version'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'must_change_password' => 'boolean',
    ];
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected static function booted()
    {
        // Every new account starts its password age at creation, whatever path
        // creates it (registration, Manajemen Pengguna, seeders). Older migrations
        // create users before the column exists, hence the schema check.
        static::creating(function (User $user) {
            if ($user->password_changed_at === null && Schema::hasColumn($user->getTable(), 'password_changed_at')) {
                $user->password_changed_at = now();
            }
        });
    }
}
