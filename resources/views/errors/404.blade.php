@extends('errors.layout')

@section('title', '404 - Page Not Found')

@section('content')
<div class="cmtk_dt">
    <h1 class="title_404">404</h1>
    <h4 class="thnk_title1">Halaman yang Anda cari tidak dapat ditemukan.</h4>
    <a href="{{ url('dashboard') }}" class="bk_btn">Kembali ke Dashboard</a>
</div>
@endsection
