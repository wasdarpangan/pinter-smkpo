@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="dsb mc">
    <div class="thm-page-header mb-3">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-cog" aria-hidden="true"></i> Pengaturan Akun</h2>
            <p class="thm-page-header__subtitle">Ganti kata sandi akun Anda.</p>
        </div>
    </div>
    @if (empty($forcedReason))
        @include('modules.general.profile._tabs', ['active' => 'password'])
    @endif
    <div class="row">@include('layouts.notification')</div>
    @if (($forcedReason ?? null) === \App\Services\Security\PasswordExpiry::REASON_ADMIN)
        <div class="alert alert-warning text-left mc-narrow" role="alert">
            <h3 class="alert-heading mb-1">Ganti password Anda</h3>
            Password akun Anda dibuat atau di-reset oleh Admin. Demi keamanan, ganti password untuk melanjutkan.
        </div>
    @elseif (($forcedReason ?? null) === \App\Services\Security\PasswordExpiry::REASON_EXPIRED)
        <div class="alert alert-danger text-left mc-narrow" role="alert">
            <h3 class="alert-heading mb-1">Password Anda sudah kedaluwarsa</h3>
            Sesuai kebijakan keamanan, password wajib diganti setiap <b>{{ $expiryMonths }} bulan</b>.
            @if ($user->password_changed_at)
                Password terakhir diganti <b>{{ IndonesianDate($user->password_changed_at->timezone(config('app.timezone'))->format('Y-m-d')) }}</b>.
            @endif
            Ganti password untuk melanjutkan.
        </div>
    @endif

    {{ html()->form('POST', url('profile/update_password'))->attributes(['autocomplete' => 'off', 'id' => 'my-form', 'class' => 'thm-form mc-narrow'])->open() }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">Perbarui Kata Sandi Anda</h3>
            <p class="thm-form__desc">Setelah kata sandi diganti, sesi di perangkat lain akan berakhir.</p>
                <div class="thm-field">
                    <label class="thm-field__label" for="myPasswordOld">Kata Sandi Lama <span class="thm-field__req">*</span></label>
                    <div class="thm-password">
                        {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Kata Sandi Lama', 'id' => 'myPasswordOld']) }}
                        <button type="button" class="thm-password__toggle" data-password-toggle="myPasswordOld" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="myPasswordNew">Kata Sandi Baru <span class="thm-field__req">*</span></label>
                    <div class="thm-password">
                        {{ html()->password('new_password')->attributes(['class' => $errors->has('new_password') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Kata sandi baru', 'id' => 'myPasswordNew']) }}
                        <button type="button" class="thm-password__toggle" data-password-toggle="myPasswordNew" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                    </div>
                    <small class="thm-field__hint">Kata Sandi baru minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;)!</small>
                    @error('new_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="myPasswordConfirm">Konfirmasi Kata Sandi Baru <span class="thm-field__req">*</span></label>
                    <div class="thm-password">
                        {{ html()->password('new_password_confirmation')->attributes(['class' => $errors->has('new_password_confirmation') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Ulangi Kata Sandi Baru', 'id' => 'myPasswordConfirm']) }}
                        <button type="button" class="thm-password__toggle" data-password-toggle="myPasswordConfirm" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('new_password_confirmation')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
        </div>
        <div class="thm-form__actions">
            @if (!empty($forcedReason))
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('logout-form').submit();">Keluar</button>
            @else
                <a href="{{ url('profile/index') }}" class="btn btn-secondary">Batal</a>
            @endif
            <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Perbarui Kata Sandi</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script type="text/javascript">
        // Show/hide password button next to the field.
        $('[data-password-toggle]').on('click', function () {
            var input = document.getElementById($(this).data('password-toggle'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $(this).attr('aria-pressed', show ? 'true' : 'false')
                .attr('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')
                .find('i').toggleClass('uil-eye', !show).toggleClass('uil-eye-slash', show);
        });
    </script>
@endsection
