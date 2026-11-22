{{-- Kerangka bersama halaman Syarat & Ketentuan dan Kebijakan Privasi (publik, tanpa login). --}}
@extends('layouts.auth')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('content')
@include('legal._style')
<div class="col-lg-10 col-md-12">
    <div class="sign_form legal-page">
        <h2>@yield('title')</h2>
        <p class="legal-meta">
            Versi {{ $version }} &middot; Berlaku sejak {{ IndonesianDate($effective_date) }}
        </p>
        <div class="legal-text">
            @yield('document')
        </div>
        <p class="mt-30 mb-0">
            <a href="{{ url('syarat-ketentuan') }}">Syarat &amp; Ketentuan</a> &middot;
            <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a> &middot;
            <a href="{{ url('/') }}">Kembali ke {{ config('app.name') }}</a>
        </p>
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection
