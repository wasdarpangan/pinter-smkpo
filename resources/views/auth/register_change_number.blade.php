@extends('layouts.auth')

@section('title', 'Verifikasi Akun')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Ubah nomor WhatsApp</h1>
    <p class="thm-auth__lead">Kode OTP baru akan dikirim ke nomor yang Anda masukkan.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('register/change_number_whatsapp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="phone_number">Nomor WhatsApp lama</label>
        <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" id="phone_number" value="{{ old('phone_number', $user->phone_number) }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" disabled>
        @error('phone_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="new_phone_number">Nomor WhatsApp baru <span class="thm-field__req">*</span></label>
        <input type="text" class="form-control @error('new_phone_number') is-invalid @enderror" name="new_phone_number" id="new_phone_number" placeholder="Contoh: 081234567890" value="{{ old('new_phone_number') }}" inputmode="numeric" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
        @error('new_phone_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Ubah Nomor + Kirim Kode OTP Ulang</button>
{{ html()->closeModelForm() }}

<p class="thm-auth__alt"><a href="{{ url('register/confirm_otp') }}">Kembali ke verifikasi akun</a></p>
@endsection
