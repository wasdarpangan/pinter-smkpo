<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Aplikasi Pembelajaran Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
    <meta name="keywords" content="Wasdar, PO, Pangan Olahan, BPOM">
    <meta name="author" content="Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.seo_noindex')
    <title>{{ config('app.name') }} - @yield('title')</title>
    <!-- Favicon Icon -->
    <link rel="shortcut icon" href="{{ asset('img/favicon.ico') }}">

    @yield('css')

    <style>
        body {
            background-color: #f8f9fa;
        }

        .file-card {
            transition: transform 0.2s;
        }

        .file-card:hover {
            transform: scale(1.05);
        }
    </style>
</head>

<body>
    @yield('content')


    @yield('js')
</body>

</html>
