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
        @include('partials.seo_noindex')
        <title>{{ config('app.name') }} - @yield('title')</title>
        
        <!-- Favicon Icon -->
        <link rel="shortcut icon" href="{{ asset('img/favicon.ico') }}">
        
        <!-- Stylesheets -->
        <link href="https://fonts.googleapis.com/css?family=Roboto:400,700,500" rel="stylesheet">
        <link href="{{ asset('asse/vendor/unicons-2.0.1/css/unicons.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/vertical-responsive-menu.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/student_dashboard.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/student_responsive.css') }}" rel="stylesheet">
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
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">

        @yield('css')
        
    </head>

{{-- Class "thm" turns on the global theme layer (public/css/theme.css); redesigned pages opt out with @section('redesigned', 'true'). --}}
<body id="bodyApp" class="{{ $__env->hasSection('redesigned') ? '' : 'thm' }}">
    <!-- Header Start -->
	{{-- One row: back to Pelatihan Saya (left), logo (centre), account menu (right). --}}
	<header class="header clearfix thm-course-header">
		<div class="container thm-course-header__bar">
			<a href="{{url('mycourse/index')}}" class="thm-course-header__back">
				<i class="uil uil-arrow-left" aria-hidden="true"></i>
				<span class="thm-course-header__back-long">Kembali ke Pelatihan Saya</span>
				<span class="thm-course-header__back-short">Pelatihan Saya</span>
			</a>
			<a href="{{url('/')}}" class="thm-course-header__logo" aria-label="{{ config('app.name') }} - beranda">
				<img src="{{ asset('img/smkpo.png') }}" height="40" alt="">
			</a>
			<div class="header_right thm-course-header__account">
				<ul>
							<li class="ui top right pointing dropdown">
								<a href="#" class="opts_account">
									<img src="{{ getProfilePhotoPath() }}" alt="">
								</a>
								<div class="menu dropdown_account">
									<div class="channel_my">
                                        <div class="profile_link">
                                            <img src="{{ getProfilePhotoPath() }}" alt="">
                                            <div class="pd_content">
                                                <div class="rhte85">
                                                    <h6>{{ session('name') }}</h6>
                                                    <div class="mef78" title="Verify">
                                                        <i class="uil uil-check-circle"></i>
                                                    </div>
                                                </div>
                                                <span>{{ session('email') }}</span>
                                            </div>							
                                        </div>
                                        {{-- <a href="{{ url('profile') }}" class="dp_link_12">Profil Saya</a>						 --}}
                                    </div>
                                    <div class="night_mode_switch__btn">
                                        <a href="#" id="night-mode" class="btn-night-mode">
                                            <i class="uil uil-moon"></i> Night mode
                                            <span class="btn-night-mode-switch">
                                                <span class="uk-switch-button"></span>
                                            </span>
                                        </a>
                                    </div>
                                    <a href="{{ url('profile/index') }}" class="item channel_item">Profil Saya</a>
                                    <a href="#" class="item channel_item" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Keluar</a>
                                    {{ html()->form('POST', url('logout'))->id('logout-form')->style('display: none')->open() }}{{ html()->form()->close() }}
								</div>
							</li>
				</ul>
			</div>
		</div>
	</header>
	<!-- Header End -->    
    <!-- Body Start -->
	<div class="wrapper _bg4586 _new89 thm-c app-shell">
        <div class="app-shell__main">
            @yield('content')
        </div>
        @include('layouts.footer')
	</div>
	<!-- Body End -->
    <div class="modal" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">  
    </div>

    <script src="{{ asset('asse/js/vertical-responsive-menu.min.js') }}"></script>
    <script src="{{ asset('asse/js/jquery-3.3.1.min.js') }}"></script>
    <script src="{{ asset('asse/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('asse/vendor/OwlCarousel/owl.carousel.js') }}"></script>
    <script src="{{ asset('asse/vendor/semantic/semantic.min.js') }}"></script>
    <script src="{{ asset('asse/js/plugins/sweetalert/sweetalert.min.js') }}"></script>
    <script src="{{ asset('asse/js/night-mode.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script type="text/javascript">
                
        window.Laravel = <?php echo json_encode([
            'csrfToken' => csrf_token(),
        ]); ?>

    </script>

    @include('partials.cookie_notice')
    @yield('js')
    
</body>
</html>
