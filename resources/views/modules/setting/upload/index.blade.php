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
<div class="row">
    <div class="col-lg-12">
        <h2 class="st_title"><i class="uil uil-cog"></i> Batas Upload</h2>
    </div>
</div>
<div class="row">
    <div class="col-lg-12">
        <div class="tab-content" style="min-height: 100vh;">
            <div class="row">
                @include('layouts.notification')
                <div class="col-xl-12">
                    <div class="top_countries">
                        <div class="statement_content">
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

                            <form method="POST" action="{{ url('setting/upload/update') }}" autocomplete="off">
                                @csrf
                                <div class="row mb-4">
                                    <label for="upload_max_size_mb" class="col-sm-3 col-form-label">Ukuran Maksimum (MB) <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                <input type="number" min="1" @if ($serverLimitMb) max="{{ $serverLimitMb }}" @endif step="1" id="upload_max_size_mb" name="upload_max_size_mb" value="{{ old('upload_max_size_mb', $global['max_mb']) }}" class="prompt srch_explore {{ $errors->has('upload_max_size_mb') ? 'is-invalid' : '' }}">
                                            </div>
                                            <small class="text-muted">Berlaku untuk semua upload. Upload yang punya batas sendiri lebih kecil (mis. logo 500 KB) tetap memakai batas sendiri.</small>
                                            {!! $errors->first('upload_max_size_mb', '<div class="invalid-feedback d-block">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Tipe File Diizinkan <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        @foreach ($groups as $group => $types)
                                            <div class="mb-2">
                                                <b class="d-block mb-1">{{ $group }}</b>
                                                @foreach ($types as $key => $type)
                                                    <label class="mr-3" style="font-weight: normal;">
                                                        <input type="checkbox" name="upload_allowed_types[]" value="{{ $key }}" @if (in_array($key, $selectedTypes, true)) checked @endif> {{ $type['label'] }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endforeach
                                        <small class="text-muted d-block">Hanya tipe pada daftar tetap ini yang dapat dipilih. Tipe yang dapat berisi kode (mis. php, html, svg, exe) tidak tersedia.</small>
                                        {!! $errors->first('upload_allowed_types', '<div class="invalid-feedback d-block">:message</div>') !!}
                                        {!! $errors->first('upload_allowed_types.*', '<div class="invalid-feedback d-block">:message</div>') !!}
                                    </div>
                                </div>

                                <div class="row justify-content-end mb-4">
                                    <div class="col-sm-9">
                                        <button type="submit" class="btn btn-danger w-md"><i class="fa fa-save"></i> Simpan</button>
                                    </div>
                                </div>
                            </form>

                            <h5 class="mb-2">Batas efektif per upload</h5>
                            <p class="text-muted mb-2">Setiap upload hanya menerima tipe yang sesuai fungsinya <b>dan</b> dicentang di atas, dengan ukuran terkecil antara batas upload itu, ukuran maksimum di atas, dan batas server.</p>
                            <div class="table-responsive">
                                <table class="table table-sm">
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
                                                <td>{{ $point['label'] }}</td>
                                                <td>{{ implode(', ', array_map(fn ($type) => $catalog[$type]['label'] ?? $type, $point['types'])) }}</td>
                                                <td>{{ $effective ? implode(', ', array_map(fn ($type) => $catalog[$type]['label'] ?? $type, $effective)) : '-' }}</td>
                                                <td>{{ \App\Services\Upload\UploadPolicy::formatKb($policy->maxKb($key)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
