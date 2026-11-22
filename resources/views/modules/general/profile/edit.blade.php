@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="dsb mc">
    <div class="thm-page-header mb-3">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-cog" aria-hidden="true"></i> Pengaturan Akun</h2>
            <p class="thm-page-header__subtitle">Perbarui data diri dan kontak Anda.</p>
        </div>
    </div>
    @include('modules.general.profile._tabs', ['active' => 'edit'])
    <div class="row">@include('layouts.notification')</div>

    {{ html()->modelForm($user, 'POST', url('profile/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">Data diri</h3>
            <p class="thm-form__desc">Sesuai KTP. Nama tercetak di sertifikat.</p>
            <div class="thm-form__grid">
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="name">Nama Lengkap <span class="thm-field__req">*</span></label>
                    {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'form-control is-invalid' : 'form-control', 'id' => 'name', 'placeholder' => 'Contoh : Katelin Gerlach, S.E.']) }}
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="nik">NIK <span class="thm-field__req">*</span></label>
                    {{ html()->text('nik', null)->attributes(['class' => $errors->has('nik') ? 'form-control is-invalid' : 'form-control', 'id' => 'nik', 'placeholder' => 'NIK', 'inputmode' => 'numeric', 'onkeypress' => "return (event.charCode >= 48 && event.charCode <= 57)"]) }}
                    @error('nik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="address">Alamat <span class="thm-field__req">*</span></label>
                    {{ html()->text('address', null)->attributes(['class' => $errors->has('address') ? 'form-control is-invalid' : 'form-control', 'id' => 'address', 'placeholder' => 'Alamat']) }}
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Kontak</h3>
            <p class="thm-form__desc">Dipakai untuk notifikasi dan kode OTP.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="email">Email @if ($user->email_verified_at)<span class="thm-badge thm-badge--success">Terverifikasi</span>@else<span class="thm-badge thm-badge--warning">Belum Terverifikasi</span>@endif <span class="thm-field__req">*</span></label>
                    {{ html()->text('email', null)->attributes(['class' => $errors->has('email') ? 'form-control is-invalid' : 'form-control', 'id' => 'email', 'placeholder' => 'Contoh : smkpo@pom.go.id']) }}
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="phone_number">No Whatsapp @if ($user->phone_number_verified_at)<span class="thm-badge thm-badge--success">Terverifikasi</span>@else<span class="thm-badge thm-badge--warning">Belum Terverifikasi</span>@endif <span class="thm-field__req">*</span></label>
                    {{ html()->text('phone_number', null)->attributes(['class' => $errors->has('phone_number') ? 'form-control is-invalid' : 'form-control', 'id' => 'phone_number', 'placeholder' => 'Nomor Whatsapp', 'readonly' => 'readonly', 'onkeypress' => "return (event.charCode >= 48 && event.charCode <= 57)"]) }}
                    <small class="thm-field__hint">Ingin mengganti nomor? Gunakan halaman <a href="{{ url('profile/change_phone') }}">Ubah Nomor HP</a> (perlu verifikasi OTP ke nomor baru).</small>
                    @error('phone_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Instansi / perusahaan</h3>
            <p class="thm-form__desc">Tempat Anda bekerja saat ini.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="company_name">Nama Perusahaan <span class="thm-field__req">*</span></label>
                    {{ html()->text('company_name', null)->attributes(['class' => $errors->has('company_name') ? 'form-control is-invalid' : 'form-control', 'id' => 'company_name', 'placeholder' => 'Nama Perusahaan']) }}
                    @error('company_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="position">Jabatan <span class="thm-field__req">*</span></label>
                    {{ html()->text('position', null)->attributes(['class' => $errors->has('position') ? 'form-control is-invalid' : 'form-control', 'id' => 'position', 'placeholder' => 'Jabatan']) }}
                    @error('position')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Foto profil</h3>
            <p class="thm-form__desc">Kosongkan bila tidak ingin mengganti foto.</p>
            <div class="mc-photo">
                <img src="{{ getProfilePhotoPath() }}" alt="Foto profil saat ini" class="mc-avatar mc-avatar--lg">
                <div class="thm-field mb-0 flex-grow-1">
                    <label class="thm-field__label" for="profile_photo_path">Foto Profil</label>
                    {{ html()->file('profile_photo_path')->attributes(array_merge(['class' => $errors->has('profile_photo_path') ? 'form-control is-invalid' : 'form-control', 'id' => 'profile_photo_path'], uploadPolicy()->attributes('profile_photo'))) }}
                    @include('partials.upload-hint', ['point' => 'profile_photo'])
                    @error('profile_photo_path')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a href="{{ url('profile/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Perbarui Profil</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
