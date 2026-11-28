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

        {{-- Apply the saved sidebar state before the first paint (no open-then-close flash). --}}
        <script>
            try { if (window.localStorage.getItem('pinterSidebarRail') === '1') { document.documentElement.classList.add('sidebar-rail'); } } catch (e) {}
        </script>
        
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
        <link href="{{ asset('css/sidebar-rail.css') }}" rel="stylesheet">
        <link href="{{ asset('css/theme.css') }}" rel="stylesheet">

        @yield('css')
        
    </head>

{{-- Class "thm" turns on the global theme layer (public/css/theme.css); redesigned pages opt out with @section('redesigned', 'true'). --}}
<body id="bodyApp" class="{{ $__env->hasSection('redesigned') ? '' : 'thm' }}">
    <!-- Header Start -->
    <header class="header clearfix">
        <button type="button" id="toggleMenu" class="toggle_menu">
          <i class='uil uil-bars'></i>
        </button>
        <button type="button" id="collapse_menu" class="collapse_menu" aria-controls="js-menu" aria-expanded="true" aria-label="Ciutkan menu">
            <i class="uil uil-bars collapse_menu--icon " aria-hidden="true"></i>
            <span class="collapse_menu--label"></span>
        </button>
        <div class="main_logo" id="logo">
            <a href="{{ url('/') }}">
                <img src="{{ asset('asse/images/logo.png') }}" class="logo-bpom" height="30" alt="">
                <img src="{{ asset('img/smkpo.png') }}" class="" height="40px" alt="">
            </a>
            <a href="{{ url('/') }}">
                <img class="logo-inverse logo-bpom" src="{{ asset('asse/images/logo.png') }}" height="30" alt="">
                <img class="logo-inverse" src="{{ asset('img/smkpo.png') }}" height="40px" alt="">
            </a>
        </div>
        @if (!empty(session('admin_id')))
        <div class="header_left">
            <ul>
                <li>
					<a href="{{ url('auth/loginass').'?'.http_build_query(['id' => session('admin_id'), 'token' => session('impersonation_token')]) }}" class="upload_btn" title="Login User {{session('admin_name')}}"><i class="fa fa-key mr-1"></i> Back Login User {{session('admin_name')}}</a>
				</li>
            </ul>
        </div>

        @endif
        @if (isAdmin())
        <div class="header_left">
            <ul>
                <li>
					<a href="javascript:void(0)" id="device-wa" class="upload_btn" title="Status Whatsapp" style="background-color:#009b43 !important"><i class="uil uil-whatsapp mr-1"></i> Whatsapp : -</a>
				</li>
            </ul>
        </div>
        @endif
        <div class="header_right">
            <ul>
                <li class="nav-item">
					<a href="javascript:void(0)" onclick="toggleFullScreen();" class="option_links">
                        <i class="fa fa-expand"></i>
                    </a>				
				</li>
                <li class="ui dropdown" tabindex="0">
					<a href="#" class="opts_account" title="Account">
						<img src="{{ getProfilePhotoPath() }}" alt="">
					</a>
					<div class="menu dropdown_account left transition hidden" tabindex="-1">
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
    </header>
    <!-- Header End -->
    <!-- Left Sidebar Start -->
    <nav class="vertical_nav" aria-label="Menu utama">
        <div class="left_section menu_left" id="js-menu" >
            <div class="left_section">
                <ul>
                    <li class="menu--item">
                        <a href="{{ url('dashboard') }}" class="menu--link {{ Active::check('dashboard', true) }}">
                            <i class="uil uil-apps menu--icon" aria-hidden="true"></i>
                            <span class="menu--label">Dashboard</span>
                        </a>
                    </li>
                    <li class="menu--item">
                        <a href="{{ url('event/index') }}" class="menu--link {{ Active::check('event', true) }}">
                            <i class='uil uil-calendar-alt menu--icon' aria-hidden="true"></i>
                            <span class="menu--label">Kalender Acara</span>
                        </a>
                    </li>
                    <li class="menu--item">
                        <a href="{{ url('course/list') }}" class="menu--link {{ Active::check('course', true) }}">
                          <i class='uil uil-book-alt menu--icon' aria-hidden="true"></i>
                          <span class="menu--label">Pelatihan</span>
                        </a>
                    </li>
                    <li class="menu--item">
                        <a href="{{ url('mycourse/index') }}" class="menu--link {{ Active::check('mycourse', true) }}">
                          <i class='uil uil-file-alt menu--icon' aria-hidden="true"></i>
                          <span class="menu--label">Pelatihan Saya</span>
                        </a>
                    </li>
                    <li class="menu--item">
                        <a href="{{ url('mycertificate/index') }}" class="menu--link {{ Active::check('mycertificate', true) }}">
                          <i class='uil uil-award menu--icon' aria-hidden="true"></i>
                          <span class="menu--label">Sertifikat Saya</span>
                        </a>
                    </li>
                    <li class="menu--item">
                        @if (isAdmin())
                            <a href="{{ url('ticket/list') }}" class="menu--link {{ Active::check('ticket', true) }}">
                              <i class='uil uil-windsock menu--icon' aria-hidden="true"></i>
                              <span class="menu--label">Tiket Laporan</span>
                            </a>
                        @else
                            <a href="{{ url('ticket/index') }}" class="menu--link {{ Active::check('ticket', true) }}">
                              <i class='uil uil-windsock menu--icon' aria-hidden="true"></i>
                              <span class="menu--label">Tiket Laporan</span>
                            </a>
                        @endif
                    </li>
                    @if (!isAdmin())
                    <li class="menu--item">
                        <a href="{{ url('file-sharing-pinter-smpko') }}" class="menu--link {{ Active::check('file-sharing-pinter-smpko', true) }}">
                            <i class='uil uil-file menu--icon' aria-hidden="true"></i>
                            <span class="menu--label">Informasi SMKPO</span>
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @if (isAdmin())
                <div class="left_section pt-2">
                    <ul>
                        <li class="menu--item">
                            <a href="{{ url('management/user/index') }}" class="menu--link {{ Active::check('management/user', true) }}">
                                <i class='uil uil-users-alt menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Pengguna</span>
                            </a>
                        </li>
                        <li class="menu--item  menu--item__has_sub_menu {{ getActiveMenu(1, ['monitoring']) }}">
                            <label class="menu--link {{ Active::check('monitoring', true) }}" tabindex="0" role="button" aria-expanded="false" aria-controls="sub_menu_monitoring">
                                <i class='uil uil-desktop-alt menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Pemantauan</span>
                            </label>
                            <ul class="sub_menu" id="sub_menu_monitoring">
                                <li class="sub_menu--title" aria-hidden="true">Pemantauan</li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('monitoring/course/index') }}" class="sub_menu--link {{ Active::check('monitoring/course', true) }}">Pelatihan</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('monitoring/ulasan/index') }}" class="sub_menu--link {{ Active::check('monitoring/ulasan', true) }}">Ulasan Pelatihan</a>
                                </li>
                                {{-- <li class="sub_menu--item">
                                    <a href="{{ url('monitoring/feedback/index') }}" class="sub_menu--link {{ Active::check('monitoring/feedback', true) }}">Timbal Balik Pelatihan</a>
                                </li> --}}
                                {{-- <li class="sub_menu--item">
                                    <a href="{{ url('monitoring/certificate/index') }}" class="sub_menu--link {{ Active::check('monitoring/certificate', true) }}">Sertifikat</a>
                                </li> --}}
                            </ul>
                        </li>
                        <li class="menu--item  menu--item__has_sub_menu {{ getActiveMenu(1, ['master']) }}">
                            <label class="menu--link {{ Active::check('master', true) }}" tabindex="0" role="button" aria-expanded="false" aria-controls="sub_menu_master">
                                <i class='uil uil-database-alt menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Master</span>
                            </label>
                            <ul class="sub_menu" id="sub_menu_master">
                                <li class="sub_menu--title" aria-hidden="true">Master</li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('master/course/category/index') }}" class="sub_menu--link {{ Active::check('master/course/category/index', true) }}">Kategori Pelatihan</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('master/course/index') }}" class="sub_menu--link {{ Active::check('master/course', true) }}">Pelatihan</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('master/event/index') }}" class="sub_menu--link {{ Active::check('master/event', true) }}">Kalender Kegiatan</a>
                                </li>
                                {{-- <li class="sub_menu--item">
                                    <a href="{{ url('master/survey/index') }}" class="sub_menu--link {{ Active::check('master/survey', true) }}">Kuesioner</a>
                                </li> --}}
                            </ul>
                        </li>
                        {{-- Admin hanya melihat Keamanan Akun; item lain khusus Super Admin. --}}
                        <li class="menu--item  menu--item__has_sub_menu {{ getActiveMenu(1, ['setting']) }}">
                            <label class="menu--link {{ Active::check('setting', true) }}" tabindex="0" role="button" aria-expanded="false" aria-controls="sub_menu_setting">
                                <i class='uil uil-cog menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Pengaturan</span>
                            </label>
                            <ul class="sub_menu" id="sub_menu_setting">
                                <li class="sub_menu--title" aria-hidden="true">Pengaturan</li>
                                @if (isSuperAdmin())
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/app/index') }}" class="sub_menu--link {{ Active::check('setting/app', true) }}">App</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/watzap/index') }}" class="sub_menu--link {{ Active::check('setting/watzap', true) }}">Whatsapp</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/siasn/index') }}" class="sub_menu--link {{ Active::check('setting/siasn', true) }}">SIASN</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/upload/index') }}" class="sub_menu--link {{ Active::check('setting/upload', true) }}">Batas Upload</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/cache/index') }}" class="sub_menu--link {{ Active::check('setting/cache', true) }}">Status Cache</a>
                                </li>
                                @endif
                                <li class="sub_menu--item">
                                    <a href="{{ url('setting/security/index') }}" class="sub_menu--link {{ Active::check('setting/security', true) }}">Keamanan Akun</a>
                                </li>
                                <!-- <li class="sub_menu--item">
                                    <a href="{{ url('setting/role/index') }}" class="sub_menu--link {{ Active::check('setting/role', true) }}">Role</a>
                                </li> -->
                            </ul>
                        </li>
                        <li class="menu--item  menu--item__has_sub_menu {{ getActiveMenu(1, ['sharing', 'sharing/document', 'file-sharing-pinter-smpko']) }}">
                            <label class="menu--link {{ Active::check('sharing|sharing/document|file-sharing-pinter-smpko', true) }}" tabindex="0" role="button" aria-expanded="false" aria-controls="sub_menu_sharing">
                                <i class='uil uil-file menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Informasi SMKPO</span>
                            </label>
                            <ul class="sub_menu" id="sub_menu_sharing">
                                <li class="sub_menu--title" aria-hidden="true">Informasi SMKPO</li>
                                {{-- <li class="sub_menu--item">
                                    <a href="{{ url('sharing/dashboard/index') }}" class="sub_menu--link {{ Active::check('sharing/dashboard', true) }}">Dashboard</a>
                                </li> --}}
                                <li class="sub_menu--item">
                                    <a href="{{ url('sharing/document/index') }}" class="sub_menu--link {{ Active::check('sharing/document', true) }}">Pengaturan</a>
                                </li>
                                <li class="sub_menu--item">
                                    <a href="{{ url('file-sharing-pinter-smpko') }}" class="sub_menu--link {{ Active::check('file-sharing-pinter-smpko', true) }}">Preview</a>
                                </li>
                            </ul>
                        </li>
                        <li class="menu--item">
                            <a href="{{ url('logs/index') }}" class="menu--link {{ Active::check('logs', true) }}">
                                <i class='uil uil-compact-disc menu--icon' aria-hidden="true"></i>
                                <span class="menu--label">Logs</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif
        </div>
    </nav>
    <div id="sidebar-rail-tooltip" class="rail-tooltip" aria-hidden="true" hidden></div>
    <!-- Left Sidebar End -->
    <!-- Body Start -->
    <div class="wrapper app-shell">
        <div class="sa4d25 thm-c app-shell__main">
            <div class="container-fluid" id="container-main">           
                @include('partials.password_expiry_banner')
                @yield('content')

            </div>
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
    <script src="{{ asset('js/upload-limit.js') }}"></script>
    <script src="{{ asset('js/jquery.pulsate.min.js') }}"></script>
    <script type="text/javascript">
                
        window.Laravel = <?php echo json_encode([
            'csrfToken' => csrf_token(),
        ]); ?>

        jQuery('.pulse').pulsate({
            color: "#bf1c56",
            speed: 500,
            reach: 20,
            glow: true,
        });

        $( document ).ready(function() {
            // The WhatsApp indicator is rendered for admins only; skip the request otherwise.
            if (!$('#device-wa').length) {
                return;
            }
            $.ajax({
                url: '{{url('get/device-wa')}}',
                type: 'get',
                success: function(data) {
					// checking watzap (endpoint returns only {connected: true/false})
					if(data.connected === true){
						$('#device-wa').html('');
						$('#device-wa').append('<i class="uil uil-whatsapp mr-1"></i> Whatsapp : Connected');
					}else{
						$('#device-wa').html('');
	                    $('#device-wa').append('<i class="uil uil-whatsapp mr-1"></i> Whatsapp : Disconnect');
					}
                },
                error:function (exception) {
                   console.log(exception.statusText);
                }
            });
        });

    </script>

    <script type="text/javascript">
        // Row menus of admin table cards: fixed positioning, so a menu near the edge of the card
        // (last row, single result, phone width) is not clipped by the card's overflow.
        // $.fn.dropdown belongs to Semantic UI here, so the Bootstrap class is used directly.
        $(function () {
            if (!window.bootstrap || !window.bootstrap.Dropdown) { return; }
            $('.thm-table-card--admin [data-toggle="dropdown"]').each(function () {
                if (!$(this).data('bs.dropdown')) {
                    $(this).data('bs.dropdown', new window.bootstrap.Dropdown(this, { boundary: 'window', popperConfig: { positionFixed: true } }));
                }
            });
        });
    </script>

    @include('partials.cookie_notice')
    @yield('js')
    
</body>
</html>
