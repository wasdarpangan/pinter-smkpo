@extends('layouts.auth')

@section('title', 'Verifikasi Email')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Verifikasi email</h1>
    <p class="thm-auth__lead">Langkah terakhir pendaftaran.</p>
</div>

@include('auth.partials.alerts')

<div class="thm-auth__note">
    <i class="uil uil-envelope-check" aria-hidden="true"></i>
    <div>
        Nomor WhatsApp Anda sudah terverifikasi. Kami mengirim kode verifikasi ke email <b>{{ $user->email }}</b>.
        Masukkan kode tersebut untuk menyelesaikan pendaftaran.
        @if ($user->type === 'Pelaku Usaha')
            <br><small>Email salah ketik? <a href="{{ url('register/change_email') }}" class="thm-auth__link">Ubah Email</a></small>
        @endif
    </div>
</div>

{{ html()->form('POST', url('register/verify_email/verify'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="otp">Kode OTP <span class="thm-field__req">*</span></label>
        <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" id="otp" placeholder="Masukkan kode verifikasi dari email" value="" inputmode="numeric" autocomplete="one-time-code" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
        @error('otp')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Verifikasi Email &amp; Selesaikan Pendaftaran</button>
{{ html()->closeModelForm() }}

<hr class="thm-auth__divider">
{{ html()->form('POST', url('register/verify_email/send_otp'))->attributes(['autocomplete' => 'off'])->open() }}
    <button class="btn btn-outline-secondary btn-block" type="submit">Kirim Kode Verifikasi Ulang</button>
{{ html()->closeModelForm() }}
@endsection
