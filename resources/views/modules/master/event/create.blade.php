@extends('layouts.app')

@section('title', $title.' Kalender Kegiatan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Master</li>
            <li><a href="{{ url('master/event/index') }}">Kalender Kegiatan</a></li>
            <li aria-current="page">{{ $title }}</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Kegiatan</h2>
        <p class="thm-page-header__subtitle">Kegiatan tampil di halaman Kalender Acara peserta sesuai rentang tanggalnya.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/event/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/event/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi kegiatan</h3>
            <p class="thm-form__desc">Judul dan uraian singkat kegiatan.</p>
            <div class="thm-field">
                <label class="thm-field__label" for="title">Judul Kegiatan <span class="thm-field__req">*</span></label>
                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Contoh: Sosialisasi CPPOB Wilayah Jawa Barat', 'autocomplete' => "off"]) }}
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="thm-field">
                <label class="thm-field__label" for="description">Deskripsi <span class="thm-field__req">*</span></label>
                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'form-control is-invalid' : 'form-control', 'id' => 'description', 'autocomplete' => "off", 'placeholder' => 'Deskripsi kegiatan', 'rows' => '5']) }}
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Jadwal dan kategori</h3>
            <p class="thm-form__desc">Rentang tanggal pelaksanaan dan kategori kegiatan.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="date-range">Tanggal Kegiatan <span class="thm-field__req">*</span></label>
                    {{ html()->text('daterange', $daterange)->attributes(['class' => $errors->has('daterange') ? 'form-control is-invalid' : 'form-control', 'autocomplete' => "off", 'placeholder' => 'Tanggal Kegiatan', 'id' => 'date-range']) }}
                    <small class="thm-field__hint">Pilih tanggal mulai dan tanggal selesai.</small>
                    @error('daterange')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="category">Kategori <span class="thm-field__req">*</span></label>
                    {{ html()->text('category', null)->attributes(['class' => $errors->has('category') ? 'form-control is-invalid' : 'form-control', 'id' => 'category', 'autocomplete' => "off", 'placeholder' => 'Contoh: Sosialisasi']) }}
                    @error('category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('master/event/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection

@section('js')
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script type="text/javascript">
        $(function() {
            $("#my-form").submit(function (e) {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                return true;
            });

            $('#date-range').daterangepicker({
                opens: 'left',
                locale: {
                    format: 'YYYY-MM-DD'
                }
            }, function(start, end, label) {
                console.log("A new date selection was made: " + start.format('YYYY-MM-DD') + ' to ' + end.format('YYYY-MM-DD'));
            });
        });
    </script>
@endsection