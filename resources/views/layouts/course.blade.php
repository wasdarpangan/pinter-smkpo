<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, shrink-to-fit=9">
        <meta name="description" content="Aplikasi Pembelajaran Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="keywords" content="Wasdar, PO, Pangan Olahan, BPOM">
        <meta name="author" content="Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
        <meta name="csrf-token" content="{{ csrf_token() }}">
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

        @yield('css')
        
    </head>

<body id="bodyApp">
    <!-- Header Start -->
	<header class="header clearfix">
		<div class="container">
			<div class="row">
				<div class="col-12">
					<div class="back_link">
						<a href="{{url('mycourse/index')}}" class="hde151" title="Kembali ke Pelatihan Saya">Kembali ke Pelatihan Saya</a>
						<a href="{{url('mycourse/index')}}" class="hde152" title="Kembali ke Pelatihan Saya">Pelatihan Saya</a>
					</div>
					<div class="ml_item">
						<div class="main_logo_course main_logo15" id="logo">
							<a href="{{url('/')}}"><img src="{{ asset('img/smkpo.png') }}" height="40px" alt=""></a>
							<a href="{{url('/')}}"><img class="logo-inverse" src="{{ asset('img/smkpo.png') }}" height="40px" alt=""></a>
						</div>				
					</div>				
					<div class="header_right pr-0">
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
                                    <a href="{{ url('logout') }}" class="item channel_item">Keluar</a>
								</div>
							</li>
						</ul>
					</div>		
				</div>		
			</div>
		</div>
	</header>
	<!-- Header End -->    
    <!-- Body Start -->
	<div class="wrapper _bg4586 _new89">	
        @yield('content')	

        <footer class="footer mt-30">
            <div class="container-fluid">
                <div style="padding: 20px 0;">
                    <div class="row">
                        <div class="col-md-8">
                            <ul class="fotb_left">
                                <li>
                                    <a href="{{ url('/') }}">
                                        <div class="footer_logo">
                                            <img src="{{ asset('asse/images/bpom-white.png') }}" alt="">
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <p>© <script>document.write(new Date().getFullYear())</script> <a href="https://peredaranpangan.pom.go.id/" target="_blank" class="text-white"><strong>Direktorat Pengawasan Peredaran Pangan Olahan BPOM</strong></a>. All Rights Reserved.</p>
                                    <p class="mt-1"><a href="{{ url('syarat-ketentuan') }}" target="_blank" rel="noopener" class="text-white">Syarat &amp; Ketentuan</a> &middot; <a href="{{ url('kebijakan-privasi') }}" target="_blank" rel="noopener" class="text-white">Kebijakan Privasi</a></p>
                                </li>
                            </ul>
                        </div>                    
                    </div>
                </div>
            </div>
        </footer>	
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
