@extends('layouts.app')

@section('title', 'Feedback Pelatihan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Feedback Pelatihan</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form Feedback Pelatihan</h2>
            </div>
            <div class="statement_content">
                {{ html()->form('POST', url('mycourse/survey_submit'))->attributes(['id' => 'my-form'])->open() }}
                {{ html()->hidden('id', $cu->id) }}
                @foreach ($items as $key => $item)
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label font-weight-bold">{{ $item->survey->label }} <span class="text-danger">*</span></label>
                            <input type="hidden" name="poin[{{ $item->id }}]" value="">
                            <div class="rating">
                                <input type="radio" name="poin[{{ $item->id }}]" value="5" id="{{ $item->id }}_5" {{ ($item->poin==5) ? 'checked' : '' }}><label for="{{ $item->id }}_5">☆</label>
                                <input type="radio" name="poin[{{ $item->id }}]" value="4" id="{{ $item->id }}_4" {{ ($item->poin==4) ? 'checked' : '' }}><label for="{{ $item->id }}_4">☆</label>
                                <input type="radio" name="poin[{{ $item->id }}]" value="3" id="{{ $item->id }}_3" {{ ($item->poin==3) ? 'checked' : '' }}><label for="{{ $item->id }}_3">☆</label>
                                <input type="radio" name="poin[{{ $item->id }}]" value="2" id="{{ $item->id }}_2" {{ ($item->poin==2) ? 'checked' : '' }}><label for="{{ $item->id }}_2">☆</label>
                                <input type="radio" name="poin[{{ $item->id }}]" value="1" id="{{ $item->id }}_1" {{ ($item->poin==1) ? 'checked' : '' }}><label for="{{ $item->id }}_1">☆</label>
                            </div>
                            {!! $errors->first('poin', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <hr>
                @endforeach
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label font-weight-bold">Review Pelatihan <span class="text-danger">*</span></label>
                        {{ html()->textarea('feedback', $cu->feedback)->attributes(['class' => $errors->has('feedback') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Isi disini', 'rows' => '3']) }}
                        {!! $errors->first('feedback', '<div class="invalid-feedback">:message</div>') !!}
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="customCheck1" name="feedback_secret" {{ ($cu->feedback_secret) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="customCheck1">Sembuyikan nama saya dalam halaman review</label>
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit">Kirim</button>
                </div>
                {{ html()->closeModelForm() }}
            </div>
        </div>
    </div>            
</div>
@endsection

@section('css')
    <style type="text/css">
        .rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: left;
        }

        .rating > input { display: none; }

        .rating > label {
            position: relative;
            width: 1.2em;
            font-size: 1.8vw;
            color: #FFD600;
            cursor: pointer;
        }

        .rating > label::before { 
          content: "\2605";
          position: absolute;
          opacity: 0;
        }

        .rating > label:hover:before,
        .rating > label:hover ~ label:before {
            opacity: 1 !important;
        }

        .rating > input:checked ~ label:before {
            opacity:1;
        }

        .rating:hover > input:checked ~ label:before { opacity: 0.4; }

        h1, p { text-align: center; }
        h1 { margin-top:150px; }
        p { font-size: 1.2rem; }

        @media only screen and (max-width: 600px) {
            h1 { font-size: 14px; }
            p { font-size: 12px; }
        }
    </style>
@endsection

@section('js')
    
@endsection