@extends('layouts.app')

@section('title', 'Ubah Nomor HP')

@section('content')
<div class="dsb mc">
    <div class="thm-page-header mb-3">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-cog" aria-hidden="true"></i> Pengaturan Akun</h2>
            <p class="thm-page-header__subtitle">Ganti nomor WhatsApp dengan verifikasi OTP ke nomor baru.</p>
        </div>
    </div>
    @include('modules.general.profile._tabs', ['active' => 'change_phone'])
    <div class="row">@include('layouts.notification')</div>
    @include('auth.partials.alerts')

    @php($pendingPhoneNumber = session('change_phone_pending'))
    <div class="thm-form mc-narrow">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Ubah Nomor WhatsApp</h3>
            <p class="thm-form__desc">
                Nomor HP hanya dapat diubah setelah Anda memasukkan kata sandi dan memverifikasi
                kode OTP yang dikirim ke <b>nomor baru</b>. Nomor lama Anda akan diberi tahu setelah
                perubahan berhasil.
            </p>
            <dl class="thm-kv mb-3">
                <dt>Nomor terdaftar saat ini</dt>
                <dd><b>{{ $user->phone_number }}</b> @if ($user->phone_number_verified_at)<span class="thm-badge thm-badge--success">Terverifikasi</span>@else<span class="thm-badge thm-badge--warning">Belum Terverifikasi</span>@endif</dd>
            </dl>

            @if (empty($pendingPhoneNumber))
                {{ html()->form('POST', url('profile/change_phone/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                <div class="thm-field">
                    <label class="thm-field__label" for="myPasswordOld">Kata Sandi Anda <span class="thm-field__req">*</span></label>
                    <div class="thm-password">
                        {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Kata Sandi Anda', 'id' => 'myPasswordOld']) }}
                        <button type="button" class="thm-password__toggle" data-password-toggle="myPasswordOld" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                    <div class="thm-field">
                        <label class="thm-field__label" for="new_phone_number">Nomor WhatsApp Baru <span class="thm-field__req">*</span></label>
                        {{ html()->text('new_phone_number', old('new_phone_number'))->attributes(['class' => $errors->has('new_phone_number') ? 'form-control is-invalid' : 'form-control', 'id' => 'new_phone_number', 'placeholder' => 'Contoh : 081234567890', 'inputmode' => 'numeric', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                        @error('new_phone_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mc-form-submit">
                        <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-message" aria-hidden="true"></i> Kirim Kode OTP ke Nomor Baru</button>
                    </div>
                {{ html()->closeModelForm() }}
            @else
                <div class="alert alert-info text-left" role="alert">
                    Kode OTP sudah dikirim ke nomor baru <b>{{ $pendingPhoneNumber }}</b>. Masukkan kode tersebut di bawah ini.
                </div>
                {{ html()->form('POST', url('profile/change_phone/verify'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                    <div class="thm-field">
                        <label class="thm-field__label" for="otp">Kode OTP <span class="thm-field__req">*</span></label>
                        {{ html()->text('otp', '')->attributes(['class' => $errors->has('otp') ? 'form-control is-invalid' : 'form-control', 'id' => 'otp', 'placeholder' => 'Masukkan kode OTP', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                        @error('otp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mc-form-submit">
                        <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan Nomor Baru</button>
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
