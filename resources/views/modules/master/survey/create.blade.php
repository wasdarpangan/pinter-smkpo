@extends('layouts.app')

@section('title', $title.' Survey')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> {{ $title }} Survey</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Survey</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {!! Form::open(['url' => 'master/survey/store', 'method' => 'post', 'id' => 'my-form']) !!}
                @else
                    {!! Form::model($data, ['url' => 'master/survey/update', 'method' => 'post', 'id' => 'my-form']) !!}
                    {!! Form::hidden('id', $data->id) !!}
                @endif
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label font-weight-bold">Label Survey <span class="text-danger">*</span></label>
                        {!! Form::text('label', null, ['class' => $errors->has('label') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Label Survey']) !!}
                        {!! $errors->first('label', '<div class="invalid-feedback">:message</div>') !!}
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Jenis Survey <span class="text-danger">*</span></label>
                        {!! Form::select('type', ['Skala' => 'Skala', 'Free Text' => 'Free Text'], null, ['class' => $errors->has('type') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Choose...']) !!}
                        {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
                    </div>
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold">Urutan <span class="text-danger">*</span></label>
                        {!! Form::number('order', $order, ['class' => $errors->has('order') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Urutan', 'required']) !!}
                        {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit">Submit</button>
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