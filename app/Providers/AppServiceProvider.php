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
    }
}
