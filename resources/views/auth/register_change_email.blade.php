@extends('layouts.auth')

@section('title', 'Ubah Email')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Ubah email</h1>
    <p class="thm-auth__lead">Kode verifikasi baru akan dikirim ke email yang Anda masukkan.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('register/change_email'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="old_email">Email lama</label>
        <input type="text" class="form-control" id="old_email" value="{{ $user->email }}" disabled>
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="new_email">Email baru <span class="thm-field__req">*</span></label>
        <input type="email" class="form-control @error('new_email') is-invalid @enderror" name="new_email" id="new_email" placeholder="Contoh: nama@contoh.go.id" value="{{ old('new_email') }}" maxlength="100" autocomplete="email">
        @error('new_email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Ubah Email + Kirim Kode Verifikasi</button>
{{ html()->closeModelForm() }}

<p class="thm-auth__alt"><a href="{{ url('register/verify_email') }}">Kembali ke verifikasi email</a></p>
@endsection
