@extends('layouts.auth')

@section('title', 'Login')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Masuk</h1>
    <p class="thm-auth__lead">Gunakan email atau nomor WhatsApp yang terdaftar di {{ config('app.name') }}.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('login'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="username">Email / nomor WhatsApp</label>
        <input class="form-control @error('username') is-invalid @enderror" type="text" required name="username" id="username" placeholder="Contoh: nama@contoh.go.id" value="{{ old('username') }}" autocomplete="username">
        @error('username')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="myPassword">Kata sandi</label>
        <div class="thm-password">
            <input class="form-control @error('password') is-invalid @enderror" type="password" required name="password" id="myPassword" placeholder="Masukkan kata sandi Anda" autocomplete="current-password">
            <button type="button" class="thm-password__toggle" data-password-toggle="myPassword" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
        </div>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-auth__row">
        <span></span>
        <a href="{{ url('password/reset') }}">Lupa kata sandi?</a>
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Masuk</button>
{{ html()->closeModelForm() }}

<p class="thm-auth__alt">Belum punya akun? <a href="{{ url('register') }}">Daftar</a></p>
@endsection
