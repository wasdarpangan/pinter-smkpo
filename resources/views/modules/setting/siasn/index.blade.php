@extends('layouts.app')

@section('title', 'SIASN')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">SIASN</li>
        </ol>
        <h2 class="thm-page-header__title">SIASN</h2>
        <p class="thm-page-header__subtitle">Koneksi ke SIASN untuk pemeriksaan pendaftaran Pengawas.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    {{-- Username dan password tidak pernah dikirim kembali ke browser. --}}
    <form method="POST" action="{{ url('setting/siasn/update') }}" autocomplete="off" id="my-form" class="thm-form">
        @csrf
        <input type="hidden" name="current_password" value="">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Sumber kredensial</h3>
            <p class="thm-form__desc">Set kredensial yang sedang dipakai aplikasi.</p>
            @if ($errors->has('current_password'))
                <div class="alert alert-danger">{{ $errors->first('current_password') }}</div>
            @endif
            @if (!empty($plaintextColumns))
                <div class="alert alert-warning">
                    Kredensial masih tersimpan sebagai plaintext ({{ implode(', ', $plaintextColumns) }}). Simpan ulang isian tersebut di halaman ini agar tersimpan terenkripsi.
                </div>
            @endif
            <div class="alert alert-info d-flex" style="gap: 10px;" id="siasn-source-status">
                <i class="uil uil-info-circle" aria-hidden="true"></i>
                <div class="thm-cell-main__text">
                    @if ($siasnSource === \App\Services\Settings\AppCredentials::SOURCE_DATABASE)
                        Yang dipakai: <b>isian di halaman ini</b>
                    @elseif ($siasnSource === \App\Services\Settings\AppCredentials::SOURCE_ENV)
                        Yang dipakai: <b>environment</b> (isian di halaman ini kosong atau tidak lengkap)
                    @else
                        Belum dikonfigurasi
                    @endif
                    <br>Base URL yang dipakai: <code>{{ $activeBaseUrl !== '' ? $activeBaseUrl : '-' }}</code>
                    <small class="d-block mt-1">Isian di halaman ini dipakai bila username <b>dan</b> password terisi; selain itu base URL, username, dan password diambil dari environment. Base URL wajib <code>https://</code>. Menyimpan atau menghapus kredensial SIASN memerlukan konfirmasi password.</small>
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Endpoint dan kredensial</h3>
            <p class="thm-form__desc">Nilai username dan password yang tersimpan tidak ditampilkan. Kosongkan bila tidak diubah.</p>
            <div class="thm-field">
                <label class="thm-field__label" for="siasn_base_url">Base URL</label>
                <input type="text" name="siasn_base_url" id="siasn_base_url" maxlength="255" autocomplete="off"
                       class="form-control {{ $errors->has('siasn_base_url') ? 'is-invalid' : '' }}"
                       placeholder="https://siasn.pom.go.id/ (kosong = dari environment)"
                       value="{{ old('siasn_base_url', $data->siasn_base_url) }}">
                @error('siasn_base_url')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="siasn_username">Username</label>
                    <input type="text" name="siasn_username" id="siasn_username" maxlength="255" autocomplete="off" data-lpignore="true"
                           class="form-control {{ $errors->has('siasn_username') ? 'is-invalid' : '' }}"
                           placeholder="{{ in_array('siasn_username', $storedFields, true) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Username' }}" value="">
                    <small class="thm-field__hint">{{ in_array('siasn_username', $storedFields, true) ? 'Tersimpan' : 'Belum diisi' }}</small>
                    @error('siasn_username')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="siasn_password">Password</label>
                    <input type="password" name="siasn_password" id="siasn_password" maxlength="255" autocomplete="new-password" data-lpignore="true"
                           class="form-control {{ $errors->has('siasn_password') ? 'is-invalid' : '' }}"
                           placeholder="{{ in_array('siasn_password', $storedFields, true) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Password' }}" value="">
                    <small class="thm-field__hint">{{ in_array('siasn_password', $storedFields, true) ? 'Tersimpan' : 'Belum diisi' }}</small>
                    @error('siasn_password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Tes koneksi</h3>
            <p class="thm-form__desc">Tes koneksi mencoba login ke SIASN dengan nilai di form tanpa menyimpannya. Username/password yang dikosongkan memakai nilai tersimpan hanya bila base URL sama dengan base URL yang sedang dipakai; untuk base URL lain, isi username dan password.</p>
            <div class="mb-3">
                <button type="button" class="btn btn-info" id="btn-test-connection"><i class="uil uil-plug" aria-hidden="true"></i> Tes koneksi</button>
            </div>
            <div id="siasn-test-result" class="alert d-none" role="status" aria-live="polite"></div>
        </div>
        <div class="thm-form__actions">
            @if ($hasStoredCredentials)
                <button type="button" class="btn btn-outline-danger mr-auto" id="btn-clear-credentials"><i class="uil uil-redo" aria-hidden="true"></i> Hapus isian, gunakan environment</button>
            @endif
            <a href="{{ url('setting/siasn/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    </form>
    @include('modules.setting.partials.credential-confirm', ['set' => 'SIASN', 'clearUrl' => url('setting/siasn/clear_credentials')])
</div>
@endsection

@section('js')
    @include('modules.setting.partials.credential-confirm-js', ['watchFields' => ['siasn_base_url'], 'secretFields' => ['siasn_username', 'siasn_password']])
    <script type="text/javascript">
        $(function () {
            var $result = $('#siasn-test-result');
            var $button = $('#btn-test-connection');
            var buttonHtml = $button.html();

            // Hasil hanya "Berhasil" atau "Gagal: <alasan umum>", ditampilkan sebagai teks.
            function showResult(ok, message) {
                $result.removeClass('d-none alert-success alert-danger')
                    .addClass(ok ? 'alert-success' : 'alert-danger')
                    .text(message);
            }

            $button.on('click', function () {
                $button.prop('disabled', true).text('Menguji...');
                $.ajax({
                    url: '{{ url('setting/siasn/test_connection') }}',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: $('#my-form input[name="_token"]').val(),
                        siasn_base_url: $('#siasn_base_url').val(),
                        siasn_username: $('#siasn_username').val(),
                        siasn_password: $('#siasn_password').val()
                    },
                    success: function (data) {
                        showResult(data.status === 'OK', data.message || 'Gagal: tidak dapat terhubung ke server SIASN.');
                    },
                    error: function (xhr) {
                        var data = xhr.responseJSON || {};
                        showResult(false, data.message || 'Gagal: tes koneksi tidak dapat dijalankan.');
                    },
                    complete: function () {
                        $button.prop('disabled', false).html(buttonHtml);
                    }
                });
            });
        });
    </script>
@endsection
