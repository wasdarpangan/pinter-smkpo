@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">App</li>
        </ol>
        <h2 class="thm-page-header__title">Pengaturan Aplikasi</h2>
        <p class="thm-page-header__subtitle">Identitas aplikasi, server email (SMTP), dan berkas pendukung.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    {{ html()->modelForm($data, 'POST', url('setting/app/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
        <input type="hidden" name="current_password" value="">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Identitas aplikasi</h3>
            <p class="thm-form__desc">Nama yang tampil di aplikasi.</p>
            <div class="thm-field">
                <label class="thm-field__label" for="name">Nama Aplikasi <span class="thm-field__req">*</span></label>
                {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'form-control is-invalid' : 'form-control', 'id' => 'name', 'placeholder' => 'Nama Aplikasi']) }}
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Server email (SMTP)</h3>
            <p class="thm-form__desc">Dipakai untuk mengirim OTP dan notifikasi email.</p>
            @if ($errors->has('current_password'))
                <div class="alert alert-danger">{{ $errors->first('current_password') }}</div>
            @endif
            @if (!empty($plaintextColumns))
                <div class="alert alert-warning">
                    Kredensial masih tersimpan sebagai plaintext ({{ implode(', ', $plaintextColumns) }}). Jalankan migration atau simpan ulang isian tersebut di halaman ini agar tersimpan terenkripsi.
                </div>
            @endif
            <div class="alert alert-info d-flex" style="gap: 10px;">
                <i class="uil uil-info-circle" aria-hidden="true"></i>
                <div>
                    <span class="d-block font-weight-bold">Sumber kredensial SMTP</span>
                    @if ($mailSource === \App\Services\Settings\AppCredentials::SOURCE_DATABASE)
                        Yang dipakai: <b>isian di halaman ini</b>
                    @elseif ($mailSource === \App\Services\Settings\AppCredentials::SOURCE_ENV)
                        Yang dipakai: <b>environment</b> (isian di halaman ini kosong)
                    @else
                        Belum dikonfigurasi
                    @endif
                    <small class="d-block mt-1">Host Mail yang diisi di halaman ini didahulukan atas environment. Menyimpan atau menghapus kredensial SMTP memerlukan konfirmasi password.</small>
                </div>
            </div>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="host_mail">Host Mail <span class="thm-field__req">*</span></label>
                    {{ html()->text('host_mail', null)->attributes(['class' => $errors->has('host_mail') ? 'form-control is-invalid' : 'form-control', 'id' => 'host_mail', 'placeholder' => 'Contoh: smtp.contoh.go.id']) }}
                    @error('host_mail')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="port_mail">Port Mail <span class="thm-field__req">*</span></label>
                    {{ html()->text('port_mail', null)->attributes(['class' => $errors->has('port_mail') ? 'form-control is-invalid' : 'form-control', 'id' => 'port_mail', 'placeholder' => 'Contoh: 587', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                    @error('port_mail')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="user_mail">User Mail <span class="thm-field__req">*</span></label>
                    {{ html()->text('user_mail', null)->attributes(['class' => $errors->has('user_mail') ? 'form-control is-invalid' : 'form-control', 'id' => 'user_mail', 'placeholder' => 'User Mail']) }}
                    @error('user_mail')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="password_mail">Password Mail <span class="thm-field__req">*</span></label>
                    {{ html()->password('password_mail')->attributes(['class' => $errors->has('password_mail') ? 'form-control is-invalid' : 'form-control', 'id' => 'password_mail', 'placeholder' => !empty($data->password_mail) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Password Mail', 'autocomplete' => 'new-password']) }}
                    @error('password_mail')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Berkas pendukung</h3>
            <p class="thm-form__desc">Kosongkan bila tidak mengganti berkas.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="logo">Logo</label>
                    {{ html()->file('logo')->attributes(array_merge(['class' => $errors->has('logo') ? 'form-control is-invalid' : 'form-control', 'id' => 'logo'], uploadPolicy()->attributes('app_logo'))) }}
                    @include('partials.upload-hint', ['point' => 'app_logo'])
                    @if ($data->logo)
                        <small class="thm-field__hint"><a href="{{ url('storage/'.$data->logo) }}" target="_blank" rel="noopener"><i class="uil uil-link" aria-hidden="true"></i> Lihat berkas saat ini</a></small>
                    @endif
                    @error('logo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="manual_book">Manual Book</label>
                    {{ html()->file('manual_book')->attributes(array_merge(['class' => $errors->has('manual_book') ? 'form-control is-invalid' : 'form-control', 'id' => 'manual_book'], uploadPolicy()->attributes('manual_book'))) }}
                    @include('partials.upload-hint', ['point' => 'manual_book'])
                    @if ($data->manual_book)
                        <small class="thm-field__hint"><a href="{{ url('storage/'.$data->manual_book) }}" target="_blank" rel="noopener"><i class="uil uil-link" aria-hidden="true"></i> Lihat berkas saat ini</a></small>
                    @endif
                    @error('manual_book')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            @if ($hasStoredCredentials)
                <button type="button" class="btn btn-outline-danger mr-auto" id="btn-clear-credentials"><i class="uil uil-redo" aria-hidden="true"></i> Hapus isian, gunakan environment</button>
            @endif
            <a href="{{ url('setting/app/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
    @include('modules.setting.partials.credential-confirm', ['set' => 'SMTP', 'clearUrl' => url('setting/app/clear_credentials')])
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    @include('modules.setting.partials.credential-confirm-js', ['watchFields' => ['host_mail', 'port_mail', 'user_mail'], 'secretFields' => ['password_mail']])
@endsection