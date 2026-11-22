@extends('layouts.app')

@section('title', 'Upload Format Soal')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li><a href="{{ url('/master/course/'.$course->id.'/question/index') }}">{{ $course->title }}</a></li>
            <li aria-current="page">Upload Format Soal</li>
        </ol>
        <h2 class="thm-page-header__title">Upload Format Soal</h2>
        <p class="thm-page-header__subtitle">Soal dari file akan ditambahkan ke bank soal {{ $course->title }}.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    {{ html()->form('POST', url('master/course/'.$course->id.'/question/upload'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">File soal</h3>
            <p class="thm-form__desc">Gunakan file format soal dari tombol "Download Format Soal" di halaman Bank Soal. <a href="{{ url('files/format-soal.xlsx') }}"><i class="uil uil-file-download" aria-hidden="true"></i> Download Format Soal</a></p>
            <div class="thm-field">
                <label class="thm-field__label" for="excel">File Format Upload <span class="thm-field__req">*</span></label>
                {{ html()->file('excel')->attributes(array_merge(['class' => $errors->has('excel') ? 'form-control is-invalid' : 'form-control', 'id' => 'excel', 'required'], uploadPolicy()->attributes('question_excel'))) }}
                <small class="thm-field__hint">Upload file dalam bentuk excel! {{ uploadPolicy()->hint('question_excel') }}</small>
                @error('excel')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/master/course/'.$course->id.'/question/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-upload" aria-hidden="true"></i> Upload</button>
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
