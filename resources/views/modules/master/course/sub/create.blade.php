@extends('layouts.app')

@section('title', $title.' Sub Pembelajaran')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li><a href="{{ url('master/course/'.$course->id.'/sub/index') }}">{{ $course->title }}</a></li>
            <li aria-current="page">{{ $title }} Sub Pembelajaran</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Sub Pembelajaran</h2>
        <p class="thm-page-header__subtitle">Sub pembelajaran pada pelatihan {{ $course->title }}.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/course/'.$course->id.'/sub/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/sub/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi utama</h3>
            <p class="thm-form__desc">Judul dan deskripsi ditampilkan kepada peserta.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="order">Urutan <span class="thm-field__req">*</span></label>
                    {{ html()->text('order', $order)->attributes(['class' => $errors->has('order') ? 'form-control is-invalid' : 'form-control', 'id' => 'order', 'placeholder' => 'Urutan', 'autocomplete' => "off"]) }}
                    @error('order')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="lesson_hours">Jam Pelajaran</label>
                    {{ html()->text('lesson_hours', null)->attributes(['class' => $errors->has('lesson_hours') ? 'form-control is-invalid' : 'form-control', 'id' => 'lesson_hours', 'placeholder' => 'Jam Pelajaran', 'autocomplete' => "off"]) }}
                    @error('lesson_hours')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="title">Judul Sub Pembelajaran <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Judul Sub Pembelajaran', 'autocomplete' => "off"]) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="description">Deskripsi <span class="thm-field__req">*</span></label>
                    {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'form-control is-invalid' : 'form-control', 'id' => 'description', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Sub Pembelajaran', 'rows' => '5']) }}
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Kuis &amp; gambar</h3>
            <p class="thm-form__desc">Pilih "Ya" bila sub pembelajaran ini memiliki kuis dan bank soal sendiri.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="has_quiz">Ada Kuis? <span class="thm-field__req">*</span></label>
                    {{ html()->select('has_quiz', ['Ya' => 'Ya', 'Tidak' => 'Tidak'], $has_quiz)->attributes(['class' => $errors->has('has_quiz') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'has_quiz'])->placeholder('Pilih ...') }}
                    @error('has_quiz')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    @if ($action == 'create')
                        <label class="thm-field__label" for="image">Gambar <span class="thm-field__req">*</span></label>
                    @else
                        <label class="thm-field__label" for="image">Gambar</label>
                    @endif
                    {{ html()->file('image')->attributes(array_merge(['class' => $errors->has('image') ? 'form-control is-invalid' : 'form-control', 'id' => 'image'], uploadPolicy()->attributes('sub_image'))) }}
                    <small class="thm-field__hint">
                        @if ($action != 'create')Kosongkan jika tidak memperbarui. @endif{{ uploadPolicy()->hint('sub_image') }} Ukuran dimensi rekomendasi 480X270 pixel! <a href="{{url('/')}}/img/default_image.png">Download Gambar Default</a>
                    </small>
                    @error('image')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('master/course/'.$course->id.'/sub/index') }}">Batal</a>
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
