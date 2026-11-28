<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = 'dashboard';

    /**
     * Query parameters used by the search/filter boxes on list pages
     * (rate limiter "search").
     */
    private const SEARCH_PARAMETERS = [
        'q', 'name', 'email', 'nik', 'phone_number', 'title', 'description', 'category',
        'label', 'type', 'answers', 'code', 'subject', 'respond', 'rating', 'url',
        'date_from', 'date_to',
    ];

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });

        // Public registration lookups that use the app's credentials on external services
        // (limits per client IP, see config/rate_limit.php).
        RateLimiter::for('siasn-lookup', function (Request $request) {
            return Limit::perMinute(config('rate_limit.siasn_employee_lookup'))->by($request->ip());
        });

        RateLimiter::for('whatsapp-check', function (Request $request) {
            return Limit::perMinute(config('rate_limit.whatsapp_number_check'))->by($request->ip());
        });

        RateLimiter::for('telegram-check', function (Request $request) {
            return Limit::perMinute(config('rate_limit.telegram_chat_check'))->by($request->ip());
        });

        // OTP sending: per participant/phone and per IP. The identity is the
        // logged-in participant, the registration in progress, or the submitted
        // phone number hashed so no phone number ends up in the cache key. When no
        // number is submitted (the "kirim ke email" option), the number the reset
        // was started for identifies the caller.
        RateLimiter::for('otp-send', function (Request $request) {
            $identity = (string) (session('id') ?: session('tmp_id'));
            if ($identity === '') {
                // Raw input: anything but a string (e.g. phone_number[]=) counts as no number.
                $number = $request->input('phone_number') ?? $request->input('new_phone_number') ?? '';
                $number = is_string($number) ? $number : '';
                if ($number === '') {
                    $number = (string) session('reset_phone');
                }
                $identity = 'anon:'.hash('sha256', getTextSanitation($number));
            }

            return [
                Limit::perHour(config('rate_limit.otp_send_per_hour'))->by('otp-send:'.$identity),
                Limit::perHour(config('rate_limit.otp_send_per_hour_per_ip'))->by('otp-send-ip:'.$request->ip()),
            ];
        });

        // OTP verification: per IP. The per-code attempt limit is enforced by
        // OtpService::verify().
        RateLimiter::for('otp-verify', function (Request $request) {
            return Limit::perMinute(config('rate_limit.otp_verify_per_minute'))->by($request->ip());
        });

        // Login form submit: per username + IP and per IP (config/rate_limit.php).
        // Every attempt counts, successful or not. The username is hashed so no
        // email or phone number ends up in the cache key.
        RateLimiter::for('login', function (Request $request) {
            $username = $request->input('username');
            $username = is_string($username) ? mb_strtolower(trim($username)) : '';
            $tooMany = function (Request $request, array $headers) {
                $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));

                return redirect('login')
                    ->with('failed', 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.$seconds.' detik.')
                    ->withInput($request->only('username'))
                    ->withHeaders($headers);
            };

            return [
                Limit::perMinute(config('rate_limit.login_per_minute'))
                    ->by('login:'.hash('sha256', $username).'|'.$request->ip())
                    ->response($tooMany),
                Limit::perMinute(config('rate_limit.login_per_minute_per_ip'))
                    ->by('login-ip:'.$request->ip())
                    ->response($tooMany),
            ];
        });

        // Pengaturan -> Status Cache "Cek koneksi": per account (per IP without a
        // session), answered as JSON because the page calls it with fetch().
        RateLimiter::for('cache-check', function (Request $request) {
            return Limit::perMinute(config('rate_limit.cache_check_per_minute'))
                ->by('cache-check:'.(session('id') ?: $request->ip()))
                ->response(function (Request $request, array $headers) {
                    return response()->json(['message' => 'Terlalu sering, coba lagi sebentar.'], 429, $headers);
                });
        });

        // Public landing page: a loose per-IP limit (config/rate_limit.php).
        RateLimiter::for('landing', function (Request $request) {
            return Limit::perMinute(config('rate_limit.landing_per_minute'))->by('landing:'.$request->ip());
        });

        // List pages: only GET requests that carry a search/filter value count.
        RateLimiter::for('search', function (Request $request) {
            if (!$request->isMethod('GET')) {
                return Limit::none();
            }
            $searching = false;
            foreach (self::SEARCH_PARAMETERS as $key) {
                $value = $request->query($key);
                if ($value !== null && $value !== '') {
                    $searching = true;
                    break;
                }
            }
            if (!$searching) {
                return Limit::none();
            }

            return Limit::perMinute(config('rate_limit.search_per_minute'))
                ->by('search:'.(session('id') ?: $request->ip()));
        });
    }
}
