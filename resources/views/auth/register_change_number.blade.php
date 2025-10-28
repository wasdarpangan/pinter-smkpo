@extends('layouts.auth')

@section('title', 'Verifikasi Akun')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Verifikasi Akun</h2>
        <p>{{ config('app.name') }}</p>
        
        @if (session()->has('success'))
            <div class="alert alert-success alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Sukses!</h3>
                {!! session('success') !!}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if (session()->has('failed'))
            <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Gagal!</h3>
                {!! session('failed') !!}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {!! Form::open(['url' => 'register/change_number_whatsapp', 'method' => 'post', 'autocomplete' => 'off', 'id' => 'my-form']) !!}
        {!! Form::hidden('id', $user->id) !!}
            <div class="mb-3">
                <label class="form-label">Nomor WhatsApp Lama <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" placeholder="Masukkan email atau nomor whatsapp Anda" value="{{ old('phone_number', $user->phone_number) }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" disabled>
                {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor WhatsApp Baru <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('new_phone_number') is-invalid @enderror" name="new_phone_number" placeholder="Masukkan nomor Whatsapp baru" value="{{ old('new_phone_number') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
                {!! $errors->first('new_phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Ubah Nomor + Kirim Kode OTP Ulang</button>
            </div>
        {!! Form::close() !!}
        
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    <script type="text/javascript">
        
    </script>
@endsection