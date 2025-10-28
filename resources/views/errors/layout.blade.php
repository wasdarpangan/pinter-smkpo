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
        <link href="http://fonts.googleapis.com/css?family=Roboto:400,700,500" rel="stylesheet">
        <link href="{{ asset('asse/vendor/unicons-2.0.1/css/unicons.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/vertical-responsive-menu.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/style.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/css/responsive.css') }}" rel="stylesheet">
        
        <!-- Vendor Stylesheets -->
        <link href="{{ asset('asse/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/OwlCarousel/assets/owl.carousel.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/OwlCarousel/assets/owl.theme.default.min.css') }}" rel="stylesheet">
        <link href="{{ asset('asse/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
        <link rel="stylesheet" type="text/css" href="{{ asset('asse/vendor/semantic/semantic.min.css') }}"> 
        
    </head> 

<body class="coming_soon_style">
    
    <!-- Body Start -->
    <div class="wrapper coming_soon_wrapper">       
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="cmtk_group">
                        <div class="ct-logo">
                            <a href="{{ url('/') }}"><img src="{{ asset('asse/images/bpom-white.png') }}" alt=""></a>
                        </div>
                        
                        @yield('content')

                        <div class="tc_footer_main">
                            <div class="tc_footer_right">
                                <p>@include('layouts.copyright')</p>
                            </div>
                        </div>
                    </div>  
                </div>  
            </div>  
        </div>      
    </div>  
    <!-- Body End -->

    <script src="{{ asset('asse/js/jquery-3.3.1.min.js') }}"></script>
    <script src="{{ asset('asse/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('asse/vendor/OwlCarousel/owl.carousel.js') }}"></script>
    <script src="{{ asset('asse/vendor/semantic/semantic.min.js') }}"></script>
    <script src="{{ asset('asse/js/custom.js') }}"></script>    
    
</body>
</html>
