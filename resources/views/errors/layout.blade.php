{{--
    Shell of every error page (also errors::minimal and errors::illustrated-layout, which
    extend this view). Same look as the sign-in pages: thm-auth from public/css/theme.css,
    colours from public/css/dashboard.css (night mode included).

    Sections: code, title (heading and <title>), message, optional icon (unicons class) and
    primary ("login", "back" or "home": which button comes first).

    Kept independent of the database: the only runtime state read is the session, and only
    when it was already started for this request (unknown routes and 413 run before the
    session middleware, so they show the guest buttons).
--}}
@php
    $errorLoggedIn = rescue(fn () => request()->hasSession() && request()->session()->has('id'), false, false);
    $errorPrimary = trim($__env->yieldContent('primary', 'home'));
    $errorHomeUrl = $errorLoggedIn ? url('dashboard') : url('/');
    $errorHomeLabel = $errorLoggedIn ? 'Ke Dashboard' : 'Ke Beranda';
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.seo_noindex')
        <title>@yield('title') | {{ config('app.name') }}</title>

        <link rel="shortcut icon" href="{{ asset('asse/images/favicon.ico') }}">
        <link href="https://fonts.googleapis.com/css?family=Roboto:400,700,500" rel="stylesheet">
        <link href="{{ asset('asse/vendor/unicons-2.0.1/css/unicons.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
        <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
        {{-- Night mode (same switch as the rest of the app); only sets a class on <html>. --}}
        <script src="{{ asset('asse/js/night-mode.js') }}"></script>
    </head>

    <body class="thm">
        <div class="thm-auth thm-c">
            <aside class="thm-auth__brand">
                <div class="thm-auth__brand-inner">
                    <a href="{{ url('/') }}" class="thm-auth__home">
                        <img src="{{ asset('asse/images/bpom-white.png') }}" alt="" height="36">
                        <span>{{ config('app.name') }}</span>
                    </a>
                    <div class="thm-auth__intro">
                        <p class="thm-auth__headline">Belajar keamanan pangan olahan, kapan saja.</p>
                        <p class="thm-auth__lead-text">Platform pembelajaran Direktorat Pengawasan Peredaran Pangan Olahan BPOM untuk Pelaku Usaha dan Pengawas.</p>
                    </div>
                    <p class="thm-auth__copy">&copy; {{ date('Y') }} Direktorat Pengawasan Peredaran Pangan Olahan BPOM</p>
                </div>
            </aside>

            <main class="thm-auth__main">
                <div class="thm-auth__panel thm-error">
                    <a href="{{ url('/') }}" class="thm-auth__logo" aria-label="{{ config('app.name') }} - beranda">
                        <img src="{{ asset('asse/images/logo.png') }}" height="40" alt="">
                        <img src="{{ asset('img/smkpo.png') }}" height="36" alt="">
                    </a>

                    <span class="thm-error__icon" aria-hidden="true"><i class="uil @yield('icon', 'uil-exclamation-circle')"></i></span>
                    <p class="thm-error__code">Kode @yield('code')</p>
                    <h1 class="thm-auth__title">@yield('title')</h1>
                    <p class="thm-auth__lead thm-error__message">@yield('message')</p>

                    <div class="thm-error__actions">
                        @if ($errorPrimary === 'login' && ! $errorLoggedIn)
                            <a href="{{ url('login') }}" class="btn btn-primary">Masuk</a>
                            <a href="{{ url('/') }}" class="btn btn-secondary">Ke Beranda</a>
                        @elseif ($errorPrimary === 'back')
                            <button type="button" class="btn btn-primary" data-error-back hidden>Kembali ke halaman sebelumnya</button>
                            <a href="{{ $errorHomeUrl }}" class="btn btn-secondary">{{ $errorHomeLabel }}</a>
                        @else
                            <a href="{{ $errorHomeUrl }}" class="btn btn-primary">{{ $errorHomeLabel }}</a>
                            <button type="button" class="btn btn-secondary" data-error-back hidden>Kembali ke halaman sebelumnya</button>
                        @endif
                    </div>

                    <p class="thm-auth__legal">
                        <a href="{{ url('syarat-ketentuan') }}">Syarat &amp; Ketentuan</a> &middot; <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a>
                    </p>
                </div>
            </main>
        </div>

        <script>
            // "Kembali" only when there is a previous page in this tab.
            (function () {
                if (window.history.length < 2) { return; }
                document.querySelectorAll('[data-error-back]').forEach(function (button) {
                    button.hidden = false;
                    button.addEventListener('click', function () { window.history.back(); });
                });
            })();
        </script>
    </body>
</html>
