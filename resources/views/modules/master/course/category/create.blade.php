@extends('layouts.app')

@section('title', $title.' Kategori Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> {{ $title }} Kategori Pembelajaran</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Kategori Pembelajaran</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {!! Form::open(['url' => 'master/course/category/store', 'method' => 'post', 'id' => 'my-form', 'files' => 'true']) !!}
                @else
                    {!! Form::model($data, ['url' => 'master/course/category/update', 'method' => 'post', 'id' => 'my-form', 'files' => 'true']) !!}
                    {!! Form::hidden('id', $data->id) !!}
                @endif
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Urutan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {!! Form::text('order', $order, ['class' => $errors->has('order') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Urutan','autocomplete'=>"off"]) !!}
                            </div>
                            {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Kategori Pembelajaran <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {!! Form::text('label', null, ['class' => $errors->has('label') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kategori Pembelajaran','autocomplete'=>"off"]) !!}
                            </div>
                            {!! $errors->first('label', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Submit</button>
                    <a class="btn btn-primary" href="{{ url('/master/course/category/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
                </div>
                {!! Form::close() !!}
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
