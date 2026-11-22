@extends('layouts.auth')

@section('title', 'Pendaftaran Sukses')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <span class="thm-auth__done" aria-hidden="true"><i class="uil uil-check"></i></span>
    <h1 class="thm-auth__title">Pendaftaran berhasil</h1>
    <p class="thm-auth__lead">Pendaftaran akunmu berhasil dikirim!</p>
</div>

<div class="thm-auth__note">
    <i class="uil uil-whatsapp" aria-hidden="true"></i>
    <div>Tunggu proses verifikasi data dari Admin, informasi hasil verifikasi akan dikirim melalui Nomor WA yang telah kamu masukkan sebelumnya.</div>
</div>

<a href="{{ url('login') }}" class="btn btn-primary btn-block login-btn">Ke halaman Masuk</a>
<p class="thm-auth__alt"><a href="{{ url('/') }}">Kembali ke beranda</a></p>
@endsection
