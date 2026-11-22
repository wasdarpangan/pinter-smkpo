@extends('layouts.app')

@section('title', 'Batas Upload')

@section('content')
@php
    $selectedTypes = old('upload_allowed_types', $global['types']);
    $selectedTypes = is_array($selectedTypes) ? $selectedTypes : [];
    $groups = [];
    foreach ($catalog as $key => $type) {
        $groups[$type['group']][$key] = $type;
    }
@endphp
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">Batas Upload</li>
        </ol>
        <h2 class="thm-page-header__title">Batas Upload</h2>
        <p class="thm-page-header__subtitle">Ukuran maksimum dan tipe file yang boleh di-upload di seluruh aplikasi.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    <div class="alert alert-warning">
        <b>Batas server.</b>
        @if ($serverLimitMb)
            Batas upload PHP di server ini <b>{{ $serverLimitMb }} MB</b>; ukuran maksimum di bawah tidak bisa melebihi angka ini.
        @else
            Batas upload PHP di server ini tidak terbaca.
        @endif
        Batas web server (Nginx/Apache, mis. <code>client_max_body_size</code>) <b>tidak dapat dideteksi aplikasi</b> dan bisa lebih kecil.
        Bila upload file di bawah batas tetap gagal (pesan "Request Entity Too Large" / HTTP 413), minta pengelola server menyamakan batas web server.
    </div>

    <form method="POST" action="{{ url('setting/upload/update') }}" autocomplete="off" class="thm-form mb-4">
        @csrf
        <div class="thm-form__section">
            <h3 class="thm-form__title">Ukuran maksimum</h3>
            <p class="thm-form__desc">Berlaku untuk semua upload.</p>
            <div class="thm-field" style="max-width: 320px;">
                <label class="thm-field__label" for="upload_max_size_mb">Ukuran Maksimum (MB) <span class="thm-field__req">*</span></label>
                <input type="number" min="1" @if ($serverLimitMb) max="{{ $serverLimitMb }}" @endif step="1" id="upload_max_size_mb" name="upload_max_size_mb" value="{{ old('upload_max_size_mb', $global['max_mb']) }}" class="form-control {{ $errors->has('upload_max_size_mb') ? 'is-invalid' : '' }}">
                @error('upload_max_size_mb')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <small class="thm-field__hint mt-0 mb-3">Upload yang punya batas sendiri lebih kecil (mis. logo 500 KB) tetap memakai batas sendiri.</small>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Tipe file diizinkan <span class="thm-field__req">*</span></h3>
            <p class="thm-form__desc">Hanya tipe pada daftar tetap ini yang dapat dipilih. Tipe yang dapat berisi kode (mis. php, html, svg, exe) tidak tersedia.</p>
            <div class="thm-form__grid">
                @foreach ($groups as $group => $types)
                    <fieldset class="thm-field">
                        <legend class="thm-field__label">{{ $group }}</legend>
                        @foreach ($types as $key => $type)
                            <label class="d-inline-flex align-items-center mr-3 mb-1" style="font-weight: normal; gap: 6px;">
                                <input type="checkbox" name="upload_allowed_types[]" value="{{ $key }}" @if (in_array($key, $selectedTypes, true)) checked @endif> {{ $type['label'] }}
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            @error('upload_allowed_types')
                <div class="invalid-feedback d-block mb-3">{{ $message }}</div>
            @enderror
            @error('upload_allowed_types.*')
                <div class="invalid-feedback d-block mb-3">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-form__actions">
            <a href="{{ url('setting/upload/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    </form>

    <div class="thm-card p-0 thm-table-card thm-table-card--admin">
        <div class="thm-table-card__toolbar">
            <div>
                <h3 class="thm-card__title mb-1">Batas efektif per upload</h3>
                <p class="text-muted small mb-0">Setiap upload hanya menerima tipe yang sesuai fungsinya <b>dan</b> dicentang di atas, dengan ukuran terkecil antara batas upload itu, ukuran maksimum di atas, dan batas server.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th>Upload</th>
                        <th>Tipe file sesuai fungsi</th>
                        <th>Tipe file berlaku</th>
                        <th>Ukuran maksimum berlaku</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($points as $key => $point)
                        @php $effective = $policy->types($key); @endphp
                        <tr>
                            <td data-label="Upload"><strong>{{ $point['label'] }}</strong></td>
                            <td class="thm-cell-wrap" data-label="Sesuai fungsi">{{ implode(', ', array_map(fn ($type) => $catalog[$type]['label'] ?? $type, $point['types'])) }}</td>
                            <td class="thm-cell-wrap" data-label="Berlaku">{{ $effective ? implode(', ', array_map(fn ($type) => $catalog[$type]['label'] ?? $type, $effective)) : '-' }}</td>
                            <td class="text-nowrap" data-label="Ukuran maks.">{{ \App\Services\Upload\UploadPolicy::formatKb($policy->maxKb($key)) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
