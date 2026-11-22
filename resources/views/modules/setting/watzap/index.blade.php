@extends('layouts.app')

@section('title', 'Whatsapp')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">Whatsapp</li>
        </ol>
        <h2 class="thm-page-header__title">Whatsapp</h2>
        <p class="thm-page-header__subtitle">Kredensial WatZap untuk mengirim OTP dan notifikasi Whatsapp.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    {{ html()->modelForm($data, 'POST', url('setting/watzap/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
        <input type="hidden" name="current_password" value="">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Kredensial WatZap</h3>
            <p class="thm-form__desc">Nilai yang tersimpan tidak ditampilkan. Kosongkan field bila tidak diubah.</p>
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
                    <span class="d-block font-weight-bold">Sumber kredensial WatZap</span>
                    @if ($watzapSource === \App\Services\Settings\AppCredentials::SOURCE_DATABASE)
                        Yang dipakai: <b>isian di halaman ini</b>
                    @elseif ($watzapSource === \App\Services\Settings\AppCredentials::SOURCE_ENV)
                        Yang dipakai: <b>environment</b> (isian di halaman ini kosong)
                    @else
                        Belum dikonfigurasi
                    @endif
                    <small class="d-block mt-1">API key yang diisi di halaman ini didahulukan atas environment. Menyimpan atau menghapus kredensial WatZap memerlukan konfirmasi password.</small>
                </div>
            </div>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="api_key_watzap">Api Key <span class="thm-field__req">*</span></label>
                    {{ html()->password('api_key_watzap')->attributes(['class' => $errors->has('api_key_watzap') ? 'form-control is-invalid' : 'form-control', 'id' => 'api_key_watzap', 'placeholder' => !empty($data->api_key_watzap) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Api Key', 'autocomplete' => 'new-password']) }}
                    @error('api_key_watzap')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="number_key_watzap">Number Key <span class="thm-field__req">*</span></label>
                    {{ html()->password('number_key_watzap')->attributes(['class' => $errors->has('number_key_watzap') ? 'form-control is-invalid' : 'form-control', 'id' => 'number_key_watzap', 'placeholder' => !empty($data->number_key_watzap) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Number Key', 'autocomplete' => 'new-password']) }}
                    @error('number_key_watzap')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        @if ($watzapSource)
            <div class="thm-form__section">
                <h3 class="thm-form__title">Status perangkat</h3>
                <p class="thm-form__desc">Status nomor pengirim dari key yang sedang dipakai.</p>
                <dl class="thm-kv mb-3" id="table_device">
                    <dt>Sender Whatsapp</dt>
                    <dd><i id="sender_wa"></i></dd>
                    <dt>Expired At</dt>
                    <dd><i id="expired_wa"></i></dd>
                    <dt>Status Whatsapp</dt>
                    <dd><i id="status_wa"></i></dd>
                </dl>
            </div>
        @endif
        <div class="thm-form__actions">
            @if ($hasStoredCredentials)
                <button type="button" class="btn btn-outline-danger mr-auto" id="btn-clear-credentials"><i class="uil uil-redo" aria-hidden="true"></i> Hapus isian, gunakan environment</button>
            @endif
            <a href="{{ url('setting/watzap/index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
    @include('modules.setting.partials.credential-confirm', ['set' => 'WatZap', 'clearUrl' => url('setting/watzap/clear_credentials')])
</div>
@endsection

@section('css')

@endsection

@section('js')
    @include('modules.setting.partials.credential-confirm-js', ['watchFields' => [], 'secretFields' => ['api_key_watzap', 'number_key_watzap']])
    <script type="text/javascript">
        $(document).ready(function() {
            if (!$('#table_device').length) {
                return;
            }
            // Status key yang sedang aktif; key tidak pernah dikirim dari/ke browser.
            $.ajax({
                url: '{{ url('setting/watzap/info') }}',
                type: 'get',
                success: function(data) {
                    $('#sender_wa').text(data.wa_number || '-');
                    $('#expired_wa').text(data.expires_on || '-');
                    $('#status_wa').text(data.message ? data.message : (data.is_connected ? 'true' : 'false'));
                },
                error: function(exception) {
                    console.log(exception.statusText);
                }
            });
        });
    </script>
@endsection
