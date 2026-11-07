@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Ajukan Pengaturan Ulang Kata Sandi</h2>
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

        {{ html()->form('POST', url('password/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('phone_number') is-invalid @enderror" maxlength="15" type="text" name="phone_number" placeholder="Nomor Whatsapp" value="{{ old('phone_number') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">															
                    <i class="uil uil-phone icon icon2"></i>                    
                </div>
                {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="ui search focus mt-15">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Kirim OTP</button>
            </div>
        {{ html()->closeModelForm() }}
        <p class="mt-5 mb-3">Kembali <a href="{{ url('login') }}">Masuk</a></p>
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection