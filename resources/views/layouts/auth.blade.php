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
    </head>

    <body>
        <!-- Signup Start -->
        <div class="sign_in_up_bg">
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
            });
        </script>

        @include('partials.cookie_notice')
        @yield('js')
    </body>
</html>
