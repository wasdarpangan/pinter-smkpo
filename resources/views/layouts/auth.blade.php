<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">      
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, shrink-to-fit=9">
        <meta name="description" content="Aplikasi Pembelajaran Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="keywords" content="Wasdar, PO, Pangan Olahan, BPOM">
        <meta name="author" content="Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- Only pages that set canonical_path (Syarat & Ketentuan, Kebijakan Privasi) may
             be indexed; every other page on this layout (login, daftar, lupa password,
             OTP, persetujuan S&K) is noindex. --}}
        @hasSection('canonical_path')
        @include('partials.seo_canonical', ['path' => $__env->yieldContent('canonical_path')])
        @else
        @include('partials.seo_noindex')
        @endif
        <title>@yield('title') | {{ config('app.name') }}</title>
        
        <!-- Favicon Icon -->
        <link rel="shortcut icon" href="{{ asset('asse/images/favicon.ico') }}">
        
        <!-- Stylesheets -->
        <link href="https://fonts.googleapis.com/css?family=Roboto:400,700,500" rel="stylesheet">
        <link href="{{ asset('asse/vendor/unicons-2.0.1/css/unicons.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/vertical-responsive-menu.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/style.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/responsive.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/night-mode.css') }}" rel="stylesheet">
        <link href="{{ asset('css/app.css') }}" rel="stylesheet">
        
        <!-- Vendor Stylesheets -->
        <link href="{{ asset('asse/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/OwlCarousel/assets/owl.carousel.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/OwlCarousel/assets/owl.theme.default.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
        <link rel="stylesheet" type="text/css" href="{{ asset('asse/vendor/semantic/semantic.min.css') }}"> 
        <link href="{{ asset('asse/css/plugins/sweetalert/sweetalert.css') }}" rel="stylesheet">
        <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
        
        <style type="text/css">
            .form-control::-webkit-input-placeholder { color: #cccccc; } /*support google chrome*/
            .form-control::-moz-input-placeholder { color: #cccccc; } /*support mozilla*/
            .form-control::-ms-input-placeholder { color: #cccccc; } /*support internet explorer*/
            #icon-smkpo{
                position: fixed;
                bottom: 1.9vw;
                right: 0;
                width: 20vw;  /* 10% dari lebar viewport */
                transform: translateY(40px);
                transition: transform .3s;
            }
        </style>
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
    </head>

    {{-- Class "thm" turns on the global theme layer (public/css/theme.css); redesigned pages opt out with @section('redesigned', 'true'). --}}
    <body class="{{ $__env->hasSection('redesigned') ? '' : 'thm' }}">
        @hasSection('auth_split')
        {{-- Two-column sign-in shell (login, daftar, OTP, lupa password): brand panel on the left, form on the right. --}}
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
                    <ul class="thm-auth__points">
                        <li><i class="uil uil-book-open" aria-hidden="true"></i> Materi bertahap</li>
                        <li><i class="uil uil-file-check-alt" aria-hidden="true"></i> Pre Test &amp; Post Test</li>
                        <li><i class="uil uil-award" aria-hidden="true"></i> Sertifikat</li>
                    </ul>
                </div>
                <p class="thm-auth__copy">&copy; {{ date('Y') }} Direktorat Pengawasan Peredaran Pangan Olahan BPOM</p>
                </div>
            </aside>
            <main class="thm-auth__main">
                <div class="thm-auth__panel{{ $__env->hasSection('auth_wide') ? ' thm-auth__panel--wide' : '' }}">
                    <a href="{{ url('/') }}" class="thm-auth__logo" aria-label="{{ config('app.name') }} - beranda">
                        <img src="{{ asset('asse/images/logo.png') }}" height="40" alt="">
                        <img src="{{ asset('img/smkpo.png') }}" height="36" alt="">
                    </a>

                    @yield('content')

                    <p class="thm-auth__legal">
                        <a href="{{ url('syarat-ketentuan') }}">Syarat &amp; Ketentuan</a> &middot; <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a>
                    </p>
                </div>
            </main>
        </div>
        @else
        <!-- Signup Start -->
        <div class="sign_in_up_bg thm-c">
            <div class="container">
                <div class="row justify-content-lg-center justify-content-md-center">
                    <div class="col-lg-12">
                        <div class="main_logo25" id="logo">
                            <a href="{{ url('/') }}">
                                <img src="{{ asset('asse/images/logo.png') }}" height="50" alt="">
                                <img src="{{ asset('img/smkpo.png') }}" class="" height="43px" alt="">
                            </a>
                            <a href="{{ url('/') }}"><img class="logo-inverse" src="{{ asset('asse/images/logo.png') }}" height="50" alt=""></a>
                        </div>
                    </div>
                
                    @yield('content')

                </div>              
            </div>              
            <img src="{{ asset('img/icon-smkpo.png') }}" id="icon-smkpo" alt="">
        </div>
        <!-- Signup End -->
        @endif
        <script src="{{ asset('asse/js/jquery-3.3.1.min.js') }}"></script>
        <script src="{{ asset('asse/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('asse/vendor/OwlCarousel/owl.carousel.js') }}"></script>
        <script src="{{ asset('asse/vendor/semantic/semantic.min.js') }}"></script>
        <script src="{{ asset('asse/js/custom.js') }}"></script>    
        <script src="{{ asset('asse/js/night-mode.js') }}"></script>
        <script src="{{ asset('asse/js/plugins/sweetalert/sweetalert.min.js') }}"></script>
        <script src="{{ asset('js/upload-limit.js') }}"></script>

        <script type="text/javascript">
            window.Laravel = <?php echo json_encode([
                'csrfToken' => csrf_token(),
            ]); ?>

            $(function() {
                $("#my-form").submit(function (e) {
                    $("#btn-submit").attr('disabled', true);
                    $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                    return true;
                });

                // Show/hide password: a button next to the field, data-password-toggle="<input id>".
                $('[data-password-toggle]').on('click', function () {
                    var input = document.getElementById($(this).data('password-toggle'));
                    if (!input) { return; }
                    var show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    $(this).attr('aria-pressed', show ? 'true' : 'false')
                        .attr('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')
                        .find('i').toggleClass('uil-eye', !show).toggleClass('uil-eye-slash', show);
                });
            });
        </script>

        @include('partials.cookie_notice')
        @yield('js')
    </body>
</html>
