@extends('layouts.app')

@section('title', $title.' Kuis')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li><a href="{{ url('/master/course/'.$course->id.'/survey/index') }}">{{ $course->title }}</a></li>
            <li aria-current="page">{{ $title }} Survey</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Survey</h2>
        <p class="thm-page-header__subtitle">Pertanyaan survey pada {{ $course->title }}.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/course/'.$course->id.'/survey/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/survey/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Pertanyaan survey</h3>
            <p class="thm-form__desc">Urutan menentukan posisi pertanyaan pada form evaluasi peserta.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="order">Urutan <span class="thm-field__req">*</span></label>
                    {{ html()->number('order', null)->attributes(['class' => $errors->has('order') ? 'form-control is-invalid' : 'form-control', 'id' => 'order', 'placeholder' => 'Urutan', 'autocomplete' => "off", 'required']) }}
                    @error('order')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="label">Label Survey <span class="thm-field__req">*</span></label>
                    {{ html()->text('label', null)->attributes(['class' => $errors->has('label') ? 'form-control is-invalid' : 'form-control', 'id' => 'label', 'placeholder' => 'Label Survey', 'autocomplete' => "off"]) }}
                    @error('label')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/master/course/'.$course->id.'/survey/index') }}">Batal</a>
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
