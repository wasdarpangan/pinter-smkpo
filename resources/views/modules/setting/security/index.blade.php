@extends('layouts.app')

@section('title', 'Keamanan Akun')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">Keamanan Akun</li>
        </ol>
        <h2 class="thm-page-header__title">Pengaturan Keamanan Akun</h2>
        <p class="thm-page-header__subtitle">Masa berlaku password untuk semua pengguna.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    <form method="POST" action="{{ url('setting/security/update') }}" autocomplete="off" class="thm-form mb-4">
        @csrf
        <div class="thm-form__section">
            <h3 class="thm-form__title">Masa berlaku password</h3>
            <p class="thm-form__desc">Setelah masa berlaku habis, pengguna wajib mengganti password sebelum dapat membuka halaman lain. Pengingat tampil 7 hari sebelumnya.</p>
            <div class="thm-field" style="max-width: 320px;">
                <label class="thm-field__label" for="password_expiry_months">Wajib ganti password setiap (bulan) <span class="thm-field__req">*</span></label>
                <input type="number" min="0" max="{{ $maxMonths }}" step="1" id="password_expiry_months" name="password_expiry_months" value="{{ old('password_expiry_months', $months) }}" class="form-control {{ $errors->has('password_expiry_months') ? 'is-invalid' : '' }}">
                @error('password_expiry_months')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <small class="thm-field__hint mt-0 mb-3">0 = nonaktif. Maksimal {{ $maxMonths }} bulan. Berlaku untuk semua role. Dihitung dari tanggal password terakhir diganti; akun lama dihitung mulai tanggal fitur ini dipasang.</small>
        </div>
        <div class="thm-form__actions">
            <a href="{{ url('setting/security/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    </form>
</div>
@endsection
