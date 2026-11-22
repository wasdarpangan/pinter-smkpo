@extends('layouts.app')

@section('title', $title.' Kuis')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li><a href="{{ url('/master/course/'.$course->id.'/quiz/index') }}">{{ $course->title }}</a></li>
            <li aria-current="page">{{ $title }} Kuis</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Kuis</h2>
        <p class="thm-page-header__subtitle">Kuis pada {{ $course->title }}. Soal diambil acak dari bank soal.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/course/'.$course->id.'/quiz/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/quiz/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi kuis</h3>
            <p class="thm-form__desc">Kategori menentukan kapan kuis dikerjakan peserta.</p>
            <div class="thm-form__grid">
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="title">Judul Kuis <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Judul Kuis', 'autocomplete' => "off"]) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="category">Kategori <span class="thm-field__req">*</span></label>
                    {{ html()->select('category', $list['category'], null)->attributes(['class' => $errors->has('category') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'category'])->placeholder('Pilih ...') }}
                    @error('category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Ujian</h3>
            <p class="thm-form__desc">Durasi pengerjaan, nilai minimum kelulusan, dan jumlah soal yang ditampilkan.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="duration">Durasi <span class="thm-field__req">*</span></label>
                    {{ html()->number('duration', $duration)->attributes(['class' => $errors->has('duration') ? 'form-control is-invalid' : 'form-control', 'id' => 'duration', 'placeholder' => 'Cth : 20']) }}
                    <small class="thm-field__hint">Dalam menit.</small>
                    @error('duration')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="score_min">Skor Minimal <span class="thm-field__req">*</span></label>
                    {{ html()->text('score_min', null)->attributes(['class' => $errors->has('score_min') ? 'form-control is-invalid' : 'form-control', 'id' => 'score_min', 'placeholder' => 'Cth : 70', 'autocomplete' => "off"]) }}
                    @error('score_min')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="total_soal">Total Soal <span class="thm-field__req">*</span></label>
                    {{ html()->text('total_soal', null)->attributes(['class' => $errors->has('total_soal') ? 'form-control is-invalid' : 'form-control', 'id' => 'total_soal', 'placeholder' => 'Cth : 10', 'autocomplete' => "off"]) }}
                    <small class="thm-field__hint">Jumlah soal.</small>
                    @error('total_soal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/master/course/'.$course->id.'/quiz/index') }}">Batal</a>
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
