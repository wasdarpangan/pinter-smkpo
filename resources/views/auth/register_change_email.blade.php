@extends('layouts.auth')

@section('title', 'Ubah Email')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Ubah Email</h2>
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

        {{ html()->form('POST', url('register/change_email'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
            <div class="mb-3">
                <label class="form-label">Email Lama</label>
                <input type="text" class="form-control" value="{{ $user->email }}" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Baru <span class="text-danger">*</span></label>
                <input type="email" class="form-control @error('new_email') is-invalid @enderror" name="new_email" placeholder="Masukkan email baru" value="{{ old('new_email') }}" maxlength="100">
                {!! $errors->first('new_email', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Ubah Email + Kirim Kode Verifikasi</button>
            </div>
        {{ html()->closeModelForm() }}

        <p class="mt-3"><a href="{{ url('register/verify_email') }}">Kembali ke verifikasi email</a></p>
        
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