<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Cache, Config;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if (config('app.env') != 'local') {
            URL::forceScheme('https');
        }

        // Satu OtpRedisStore per request, sehingga pemilihan koneksi
        // (Upstash -> lokal -> DB saja) cukup dilakukan sekali.
        $this->app->singleton(\App\Services\Otp\OtpRedisStore::class);

        // Kredensial Pengaturan (database + cache Redis-nya) -> env dibaca sekali per request/job.
        $this->app->scoped(\App\Services\Settings\AppSettingCache::class);
        $this->app->scoped(\App\Services\Settings\AppCredentials::class);

        // Batas upload (Pengaturan -> Batas Upload) dibaca sekali per request.
        $this->app->scoped(\App\Services\Upload\UploadPolicy::class);

        // Masa berlaku password (Pengaturan -> Keamanan Akun) dibaca sekali per request.
        $this->app->scoped(\App\Services\Security\PasswordExpiry::class);

        // html() renders form markup identical to the removed laravelcollective/html.
        $this->app->singleton(\Spatie\Html\Html::class, \App\Support\Html\Html::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $appName = Cache::get('appName', null);
        if (is_null($appName)) {
            $appName = 'PINTeR SMKPO';
            Cache::put('appName', $appName, 600); // 10 menit
        }
        Config::set('app.name', $appName);

        // Log kunjungan hanya menyimpan metadata (url, ip, browser). Isi
        // request dan header (password, OTP, NIK, cookie sesi) tidak pernah disimpan.
        // Visits are not linked to accounts either: visitor_id is a bigint column
        // while user ids are UUIDs, so a resolved user would make the insert fail
        // on PostgreSQL.
        \Shetabit\Visitor\Models\Visit::creating(function ($visit) {
            $visit->request = null;
            $visit->headers = null;
            $visit->visitor_id = null;
            $visit->visitor_type = null;
        });
    }
}
