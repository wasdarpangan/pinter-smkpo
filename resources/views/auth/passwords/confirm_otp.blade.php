@extends('layouts.auth')

@section('title', 'Reset Password')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Atur ulang kata sandi</h1>
    <p class="thm-auth__lead">Masukkan kode OTP yang Anda terima, lalu buat kata sandi baru.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('password/update_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="phone_number">Nomor WhatsApp</label>
        <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" id="phone_number" value="{{ $phone_number }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" readonly>
        @error('phone_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="otp">Kode OTP <span class="thm-field__req">*</span></label>
        <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" id="otp" placeholder="Masukkan kode OTP Anda" value="" inputmode="numeric" autocomplete="one-time-code" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
        @error('otp')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="new_password">Kata sandi baru <span class="thm-field__req">*</span></label>
        <div class="thm-password">
            <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="new_password" placeholder="Masukkan kata sandi baru Anda" autocomplete="new-password">
            <button type="button" class="thm-password__toggle" data-password-toggle="new_password" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
        </div>
        <small class="thm-field__hint">Kata sandi minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;)!</small>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="new_password_confirmation">Konfirmasi kata sandi baru <span class="thm-field__req">*</span></label>
        <div class="thm-password">
            <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" name="password_confirmation" id="new_password_confirmation" placeholder="Ketik ulang kata sandi baru" autocomplete="new-password">
            <button type="button" class="thm-password__toggle" data-password-toggle="new_password_confirmation" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
        </div>
        @error('password_confirmation')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Atur Ulang Kata Sandi</button>
{{ html()->closeModelForm() }}

@if (!empty($emailOption))
    <hr class="thm-auth__divider">
    <p class="thm-auth__lead">
        Belum menerima kode? Anda juga bisa meminta kode dikirim ke email terverifikasi
        yang terdaftar pada akun Anda.
    </p>
    {{ html()->form('POST', url('password/send_otp_email'))->attributes(['autocomplete' => 'off'])->open() }}
        <button class="btn btn-outline-secondary btn-block" type="submit">Kirim Kode ke Email</button>
    {{ html()->closeModelForm() }}
@endif

<p class="thm-auth__alt"><a href="{{ url('login') }}">Kembali ke halaman Masuk</a></p>
@endsection
