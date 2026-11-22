@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
<div class="dsb mc">
    <div class="thm-page-header mb-3">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-cog" aria-hidden="true"></i> Pengaturan Akun</h2>
            <p class="thm-page-header__subtitle">Pastikan email Anda aktif untuk menerima kode dan informasi akun.</p>
        </div>
    </div>
    @include('modules.general.profile._tabs', ['active' => 'verify_email'])
    <div class="row">@include('layouts.notification')</div>
    @include('auth.partials.alerts')

    <div class="thm-form mc-narrow">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Verifikasi Email</h3>
            <dl class="thm-kv mb-3 mt-2">
                <dt>Email terdaftar</dt>
                <dd><b>{{ $user->email }}</b> @if ($user->email_verified_at)<span class="thm-badge thm-badge--success">Terverifikasi</span>@else<span class="thm-badge thm-badge--warning">Belum Terverifikasi</span>@endif</dd>
            </dl>

            @if ($user->email_verified_at)
                <div class="alert alert-success text-left" role="alert">
                    Email Anda sudah terverifikasi. Tidak ada langkah tambahan yang diperlukan.
                </div>
            @else
                <p class="thm-form__desc">
                    Kami akan mengirim kode verifikasi (OTP) ke alamat email di atas.
                    Kode berlaku beberapa menit dan hanya bisa dipakai satu kali.
                </p>
                {{ html()->form('POST', url('profile/verify_email/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                    <div class="mc-form-submit mb-3">
                        <button type="submit" class="btn btn-outline-primary" id="btn-submit"><i class="uil uil-message" aria-hidden="true"></i> Kirim Kode Verifikasi</button>
                    </div>
                {{ html()->closeModelForm() }}

                {{ html()->form('POST', url('profile/verify_email/verify'))->attributes(['autocomplete' => 'off'])->open() }}
                    <div class="thm-field">
                        <label class="thm-field__label" for="otp">Kode OTP <span class="thm-field__req">*</span></label>
                        {{ html()->text('otp', '')->attributes(['class' => $errors->has('otp') ? 'form-control is-invalid' : 'form-control', 'id' => 'otp', 'placeholder' => 'Masukkan kode verifikasi dari email', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                        @error('otp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mc-form-submit">
                        <button type="submit" class="btn btn-primary"><i class="uil uil-check" aria-hidden="true"></i> Verifikasi Email</button>
                    </div>
                {{ html()->closeModelForm() }}
            @endif
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
