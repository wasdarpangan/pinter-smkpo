@extends('layouts.app')

@section('title', $title.' Kategori Dokumen')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Informasi SMKPO</li>
            <li><a href="{{ url('/sharing/document/index') }}">Dokumen</a></li>
            <li aria-current="page">{{ $title }} Kategori</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Kategori Dokumen</h2>
        <p class="thm-page-header__subtitle">Kategori menjadi folder dokumen di Pusat Informasi.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    @if ($action == 'category')
        {{ html()->form('POST', url('sharing/document/store-category'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $parent_id) }}
    @else
        {{ html()->modelForm($data, 'POST', url('sharing/document/update-category'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi kategori</h3>
            <p class="thm-form__desc">Nama folder dan jenis kategorinya.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="title">Nama Dokumen <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Contoh: Peraturan BPOM', 'autocomplete' => "off"]) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="category">Kategori <span class="thm-field__req">*</span></label>
                    {{ html()->select('category', $list['category'], null)->attributes(['class' => $errors->has('category') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'category'])->placeholder('Pilih kategori') }}
                    @error('category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/sharing/document/index') }}">Batal</a>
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
