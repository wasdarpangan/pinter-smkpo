@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Lupa kata sandi</h1>
    <p class="thm-auth__lead">Masukkan nomor WhatsApp akun Anda. Kami akan mengirim kode OTP untuk mengatur ulang kata sandi.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('password/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="phone_number">Nomor WhatsApp <span class="thm-field__req">*</span></label>
        <input class="form-control @error('phone_number') is-invalid @enderror" maxlength="15" type="text" inputmode="numeric" name="phone_number" id="phone_number" placeholder="Contoh: 081234567890" value="{{ old('phone_number') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" autocomplete="tel">
        @error('phone_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Kirim OTP</button>
{{ html()->closeModelForm() }}

<p class="thm-auth__alt">Ingat kata sandi? <a href="{{ url('login') }}">Masuk</a></p>
@endsection
