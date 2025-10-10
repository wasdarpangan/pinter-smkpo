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
        if(env('APP_ENV') != 'local') {
            URL::forceScheme('https');
        }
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
