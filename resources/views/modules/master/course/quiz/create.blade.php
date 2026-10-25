@extends('layouts.app')

@section('title', $title.' Kuis')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> {{ $title }} Kuis</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Kuis Pembelajaran > {{ $course->title }}</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {{ html()->form('POST', url('master/course/'.$course->id.'/quiz/store'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/quiz/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $data->id) }}
                @endif
                <div class="row mb-3">
                    <div class="col-md-9">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Judul Kuis <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul Kuis', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('title', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Kategori <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('category') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('category', $list['category'], null)->attributes(['class' => $errors->has('category') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach ($list['category'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('category', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Durasi <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->number('duration', $duration)->attributes(['class' => $errors->has('duration') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Cth : 20']) }}
                            </div>
                            <small class="text-muted">Menit</small>
                            {!! $errors->first('duration', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Skor Minimal <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('score_min', null)->attributes(['class' => $errors->has('score_min') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Cth : 70', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('score_min', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Total Soal <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('total_soal', null)->attributes(['class' => $errors->has('total_soal') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Cth : 10', 'autocomplete' => "off"]) }}
                            </div>
                            <small class="text-muted">Soal</small>
                            {!! $errors->first('total_soal', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('/master/course/'.$course->id.'/quiz/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
                </div>
                {{ html()->closeModelForm() }}
            </div>
        </div>
    </div>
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
