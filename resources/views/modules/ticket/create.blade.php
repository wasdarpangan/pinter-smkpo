@extends('layouts.app')

@section('title', $title.' Tiket Pelaporan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('ticket/index') }}">Tiket Pelaporan</a></li>
            <li aria-current="page">{{ $title }}</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Tiket Pelaporan</h2>
        <p class="thm-page-header__subtitle">Jelaskan kendala Anda selengkap mungkin agar Admin dapat menindaklanjuti.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    @if ($action == 'create')
        {{ html()->form('POST', url('ticket/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('ticket/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Detail laporan</h3>
            <p class="thm-form__desc">Judul singkat dan uraian kendala yang Anda alami.</p>
            <div class="thm-field">
                <label class="thm-field__label" for="subject">Judul <span class="thm-field__req">*</span></label>
                {{ html()->text('subject', null)->attributes(['class' => $errors->has('subject') ? 'form-control is-invalid' : 'form-control', 'id' => 'subject', 'placeholder' => 'Contoh: Video materi tidak dapat diputar', 'autocomplete' => "off", 'required']) }}
                @error('subject')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="thm-field">
                <label class="thm-field__label" for="description">Deskripsi Pelaporan <span class="thm-field__req">*</span></label>
                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'form-control is-invalid' : 'form-control', 'id' => 'description', 'autocomplete' => "off", 'placeholder' => 'Ceritakan apa yang terjadi, di halaman mana, dan kapan', 'rows' => '5']) }}
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Dokumen pendukung</h3>
            <p class="thm-form__desc">Tangkapan layar atau dokumen yang membantu menjelaskan kendala.</p>
            <div class="thm-field" id="v-file">
                @if ($action == 'create')
                    <label class="thm-field__label" for="file_support">Dokumen Pendukung <span class="thm-field__req">*</span></label>
                @else
                    <label class="thm-field__label" for="file_support">Dokumen Pendukung</label>
                    <small class="thm-field__hint mt-0 mb-2">Kosongkan jika tidak memperbarui.
                        @if ($data->file_support)
                            <a href="{{ route('file.ticket', ['ticket' => $data->id]) }}" target="_blank" rel="noopener"><i class="uil uil-file-download" aria-hidden="true"></i> Lihat dokumen saat ini</a>
                        @endif
                    </small>
                @endif
                {{ html()->file('file_support')->attributes(array_merge(['class' => $errors->has('file_support') ? 'form-control is-invalid' : 'form-control', 'id' => 'file_support'], uploadPolicy()->attributes('ticket'))) }}
                @include('partials.upload-hint', ['point' => 'ticket'])
                @error('file_support')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('ticket/index') }}"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-message" aria-hidden="true"></i> Kirim</button>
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
