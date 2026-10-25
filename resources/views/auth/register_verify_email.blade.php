@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Verifikasi Email</h2>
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
        @if (session()->has('warning'))
            <div class="alert alert-warning alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Peringatan!</h3>
                {!! session('warning') !!}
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

        <p class="text-muted">
            Nomor WhatsApp Anda sudah terverifikasi. Langkah terakhir: kami mengirim kode verifikasi
            ke email <b>{{ $user->email }}</b>. Masukkan kode tersebut untuk menyelesaikan pendaftaran.
        </p>
        @if ($user->type === 'Pelaku Usaha')
            <p><small class="text-muted">Email salah ketik? Perbarui email Anda melalui link : <a href="{{ url('register/change_email') }}">Ubah Email</a></small></p>
        @endif

        {{ html()->form('POST', url('register/verify_email/verify'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
            <div class="mb-3">
                <label class="form-label">Kode OTP <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" placeholder="Masukkan kode verifikasi dari email" value="" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
                {!! $errors->first('otp', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Verifikasi Email &amp; Selesaikan Pendaftaran</button>
            </div>
        {{ html()->closeModelForm() }}

        {{ html()->form('POST', url('register/verify_email/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
            <hr class="my-4">
            <div class="mb-3">
                <button class="btn btn-outline-secondary btn-block login-btn" type="submit">Kirim Kode Verifikasi Ulang</button>
            </div>
        {{ html()->closeModelForm() }}
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection

@section('css')
@endsection

@section('js')
@endsection
