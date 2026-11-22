@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Atur ulang kata sandi</h1>
    <p class="thm-auth__lead">Atur ulang kata sandi akun {{ config('app.name') }} Anda.</p>
</div>

@if (session()->has('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <h3 class="alert-heading mb-1">Sukses!</h3>
        {!! session('status') !!}
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
    </div>
@endif

{{ html()->form('POST', url('password/reset'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
{{ html()->hidden('token', $token) }}
    <div class="thm-field">
        <label for="email" class="thm-field__label">Email <span class="thm-field__req">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="email" placeholder="Masukkan email" value="{{ $email ?? old('email') }}">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label for="password" class="thm-field__label">Kata sandi baru <span class="thm-field__req">*</span></label>
        <div class="thm-password">
            <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="password" placeholder="Masukkan kata sandi baru Anda">
            <button type="button" class="thm-password__toggle" data-password-toggle="password" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
        </div>
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label for="password-confirm" class="thm-field__label">Konfirmasi kata sandi baru <span class="thm-field__req">*</span></label>
        <div class="thm-password">
            <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" name="password_confirmation" id="password-confirm" placeholder="Masukkan konfirmasi kata sandi baru Anda">
            <button type="button" class="thm-password__toggle" data-password-toggle="password-confirm" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
        </div>
        @error('password_confirmation')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Atur Ulang Kata Sandi</button>
{{ html()->closeModelForm() }}
@endsection
