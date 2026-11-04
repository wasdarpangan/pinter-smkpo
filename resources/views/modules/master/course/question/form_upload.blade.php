@extends('layouts.app')

@section('title', 'Upload Format Soal')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i>Upload Format Soal</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form Upload Format Soal Pembelajaran {{ $course->title }}</h2>
            </div>
            <div class="statement_content">
                {{ html()->form('POST', url('master/course/'.$course->id.'/question/upload'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">File Format Upload <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->file('excel')->attributes(array_merge(['class' => $errors->has('excel') ? 'form-control is-invalid' : 'form-control', 'required'], uploadPolicy()->attributes('question_excel'))) }}
                            </div>
                            <small class="text-muted">Upload file dalam bentuk excel! {{ uploadPolicy()->hint('question_excel') }}</small>
                            {!! $errors->first('excel', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('/master/course/'.$course->id.'/question/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
