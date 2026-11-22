@extends('layouts.app')

@section('title', 'Verifikasi Pengguna')

@section('content')
@php($tone = ['Aktif' => 'success', 'Pengajuan' => 'warning', 'Ditolak' => 'danger'][$user->status] ?? 'neutral')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li><a href="{{ url('management/user/index') }}">Pengguna</a></li>
            <li aria-current="page">Verifikasi</li>
        </ol>
        <h2 class="thm-page-header__title">Verifikasi Pengguna</h2>
        <p class="thm-page-header__subtitle">Periksa data pendaftaran dan dokumen surat penugasan, lalu pilih hasil verifikasi.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    {{ html()->form('POST', url('management/user/verification'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
    {{ html()->hidden('id', $user->id) }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">Data pendaftaran</h3>
            <p class="thm-form__desc">Data yang diisi pengguna saat mendaftar di aplikasi {{ config('app.name') }}.</p>
            <div class="thm-detail-grid mb-3">
                <dl class="thm-kv">
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>
                    <dt>Nama Pengguna</dt>
                    <dd>{{ $user->name }}</dd>
                    <dt>NIK</dt>
                    <dd>{{ $user->nik }}</dd>
                    <dt>No WA</dt>
                    <dd>{{ $user->phone_number }}</dd>
                    <dt>Alamat</dt>
                    <dd>{{ $user->address }}</dd>
                </dl>
                <dl class="thm-kv">
                    <dt>Perusahaan</dt>
                    <dd>{{ $user->company_name }}</dd>
                    <dt>Peran</dt>
                    <dd>{{ $user->role }}</dd>
                    <dt>Status</dt>
                    <dd>@if ($user->status)<span class="thm-badge thm-badge--{{ $tone }}">{{ $user->status }}</span>@else - @endif</dd>
                    <dt>Waktu Registrasi</dt>
                    <dd>{{ $user->created_at ? IndonesianDateTime($user->created_at).' WIB' : '-' }}</dd>
                    <dt>Surat Penugasan</dt>
                    <dd>
                        @if ($user->file_letter_assignment)
                            <a href="{{ route('file.letter', ['user' => $user->id]) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener"><i class="uil uil-eye" aria-hidden="true"></i> Lihat Dokumen</a>
                        @else
                            <span class="thm-badge thm-badge--danger">Tidak ada dokumen</span>
                        @endif
                    </dd>
                </dl>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Hasil verifikasi</h3>
            <p class="thm-form__desc">Pilih Diterima atau Ditolak sesuai hasil pemeriksaan.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="status">Hasil Verifikasi <span class="thm-field__req">*</span></label>
                    {{ html()->select('status', ['Ditolak' => 'Ditolak', 'Diterima' => 'Diterima'], null)->attributes(['class' => $errors->has('status') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'status', 'required'])->placeholder('Pilih hasil verifikasi') }}
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('management/user/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')

@endsection

@section('js')
    <script src="{{ asset('asse/js/custom.js') }}"></script>  
    <script type="text/javascript">
        $(function() {
            $("#my-form").submit(function (e) {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                return true;
            });
        });
    </script>
@endsection
