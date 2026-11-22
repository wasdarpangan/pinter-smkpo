@extends('layouts.app')

@section('title', 'Ubah Status Tiket Pelaporan')

@section('content')
@php($tone = ['OPEN' => 'warning', 'ON_PROCESS' => 'info', 'DONE' => 'success'][$data->status] ?? 'neutral')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('ticket/list') }}">Tiket Pelaporan</a></li>
            <li aria-current="page">Ubah Status</li>
        </ol>
        <h2 class="thm-page-header__title">Ubah Status Tiket Pelaporan</h2>
        <p class="thm-page-header__subtitle">Perbarui status dan tuliskan hasil tindak lanjut untuk peserta.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    {{ html()->modelForm($data, 'POST', url('ticket/update_status'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    {{ html()->hidden('id', $data->id) }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">Detail laporan</h3>
            <p class="thm-form__desc">Laporan yang dikirim peserta.</p>
            <dl class="thm-kv mb-3">
                <dt>Kode</dt>
                <dd>{{ $data->code }}</dd>
                <dt>Status saat ini</dt>
                <dd><span class="thm-badge thm-badge--{{ $tone }}">{{ $data->status }}</span></dd>
                <dt>Judul</dt>
                <dd>{{ $data->subject }}</dd>
                <dt>Deskripsi</dt>
                <dd>{!! nl2br(e($data->description)) !!}</dd>
                <dt>Dokumen Pendukung</dt>
                <dd>
                    @if ($data->file_support)
                        <a href="{{ route('file.ticket', ['ticket' => $data->id]) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener"><i class="uil uil-file-download" aria-hidden="true"></i> Unduh dokumen</a>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </dd>
            </dl>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Tindak lanjut</h3>
            <p class="thm-form__desc">Hasil tindak lanjut tampil di halaman Tiket peserta.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="status">Status <span class="thm-field__req">*</span></label>
                    {{ html()->select('status', \App\Models\Ticket::statusOptions(), null)->attributes(['class' => $errors->has('status') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'status'])->placeholder('Pilih status') }}
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="respond">Hasil Tindak Lanjut</label>
                    {{ html()->textarea('respond', null)->attributes(['class' => $errors->has('respond') ? 'form-control is-invalid' : 'form-control', 'id' => 'respond', 'autocomplete' => "off", 'placeholder' => 'Hasil Tindak Lanjut', 'rows' => '5']) }}
                    @error('respond')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('ticket/list') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    
@endsection

@section('js')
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
