@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Reset Password</h2>
        <p>{{ config('app.name') }}</p>
        
        @if (session()->has('failed'))
            <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Gagal!</h3>
                {!! session('failed') !!}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {{ html()->form('POST', url('password/update_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
            <div class="mb-3">
                <label class="form-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" placeholder="Masukkan email atau nomor whatsapp Anda" value="{{ $phone_number }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" readonly>
                {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label class="form-label">Kode OTP <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" placeholder="Masukkan Kode OTP Anda" value="" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
                {!! $errors->first('otp', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label class="form-label">Kata Sandi Baru <span class="text-danger">*</span></label>
                <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Masukkan kata sandi baru Anda">
                <small class="text-muted">Kata sandi minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!</small>
                {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" name="password_confirmation" placeholder="Masukkan konfirmasi kata sandi baru Anda">
                {!! $errors->first('password_confirmation', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Atur Ulang Kata Sandi</button>
            </div>
        {{ html()->closeModelForm() }}

        @if (!empty($emailOption))
            <hr class="my-4">
            <p class="text-muted">
                Belum menerima kode? Anda juga bisa meminta kode dikirim ke email terverifikasi
                yang terdaftar pada akun Anda.
            </p>
            {{ html()->form('POST', url('password/send_otp_email'))->attributes(['autocomplete' => 'off'])->open() }}
                <div class="mb-3">
                    <button class="btn btn-outline-secondary btn-block login-btn" type="submit">Kirim Kode ke Email</button>
                </div>
            {{ html()->closeModelForm() }}
        @endif
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection