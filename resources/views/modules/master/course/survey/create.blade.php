@extends('layouts.app')

@section('title', $title.' Kuis')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> {{ $title }} Survey</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Kuis > {{ $course->title }}</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {{ html()->form('POST', url('master/course/'.$course->id.'/survey/store'))->attributes(['id' => 'my-form'])->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/survey/update'))->attributes(['id' => 'my-form'])->open() }}
                    {{ html()->hidden('id', $data->id) }}
                @endif
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Urutan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->number('order', null)->attributes(['class' => $errors->has('order') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Urutan', 'autocomplete' => "off", 'required']) }}
                            </div>
                            {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Label Survey <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('label', null)->attributes(['class' => $errors->has('label') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Label Survey', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('label', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('/master/course/'.$course->id.'/survey/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
