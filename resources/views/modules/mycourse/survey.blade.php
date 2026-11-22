@extends('layouts.app')

@section('title', 'Feedback Pelatihan')

@section('content')
<div class="dsb mc">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-comment-alt-edit" aria-hidden="true"></i> Feedback Pelatihan</h2>
            <p class="thm-page-header__subtitle">{{ $cu->course->title }} &middot; isi feedback untuk mendapatkan sertifikat.</p>
        </div>
    </div>

    <div class="row">@include('layouts.notification')</div>

    {{ html()->form('POST', url('mycourse/survey_submit'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
    {{ html()->hidden('id', $cu->id) }}
        <div class="thm-form__section">
            <h3 class="thm-form__title">Penilaian</h3>
            <p class="thm-form__desc">Beri nilai 1 sampai 5 bintang untuk setiap pernyataan.</p>
            @foreach ($items as $item)
                <fieldset class="thm-field mc-rate">
                    <legend class="thm-field__label">{{ $item->survey->label }} <span class="thm-field__req">*</span></legend>
                    <input type="hidden" name="poin[{{ $item->id }}]" value="">
                    <div class="rating">
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            <input type="radio" name="poin[{{ $item->id }}]" value="{{ $star }}" id="{{ $item->id }}_{{ $star }}" {{ ($item->poin == $star) ? 'checked' : '' }}><label for="{{ $item->id }}_{{ $star }}" title="{{ $star }} bintang"><span class="sr-only">{{ $star }} bintang</span>☆</label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            @error('poin')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Ulasan</h3>
            <p class="thm-form__desc">Ulasan tampil di halaman detail pelatihan.</p>
            <div class="thm-field">
                <label class="thm-field__label" for="feedback">Review Pelatihan <span class="thm-field__req">*</span></label>
                {{ html()->textarea('feedback', $cu->feedback)->attributes(['class' => $errors->has('feedback') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Ceritakan pengalaman Anda mengikuti pelatihan ini', 'rows' => '4', 'id' => 'feedback']) }}
                @error('feedback')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="thm-field">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="customCheck1" name="feedback_secret" {{ ($cu->feedback_secret) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="customCheck1">Sembunyikan nama saya di halaman ulasan</label>
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-message" aria-hidden="true"></i> Kirim feedback</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
    <style type="text/css">
        .mc-rate { margin: 0 0 18px; padding: 0; border: 0; }
        .rating {
            display: inline-flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        .rating > input {
            position: absolute;
            opacity: 0;
            width: 1px;
            height: 1px;
        }
        .rating > label {
            position: relative;
            width: 1.3em;
            margin: 0;
            font-size: 30px;
            line-height: 1;
            color: #d9a400;
            cursor: pointer;
        }
        .rating > label::before {
            content: "\2605";
            position: absolute;
            opacity: 0;
        }
        .rating > label:hover:before,
        .rating > label:hover ~ label:before,
        .rating > input:checked ~ label:before {
            opacity: 1 !important;
        }
        .rating:hover > input:checked ~ label:before { opacity: 0.4; }
        .rating > input:focus-visible + label {
            border-radius: 6px;
            box-shadow: var(--dsb-focus);
        }
    </style>
@endsection
