@extends('layouts.app')

@section('title', $title.' Materi')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> {{ $title }} Materi</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Materi Pembelajaran > {{ $course->title }}</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {!! Form::open(['url' => 'master/course/'.$course->id.'/content/store', 'method' => 'post', 'id' => 'my-form', 'files' => 'true']) !!}
                @else
                    {!! Form::model($data, ['url' => 'master/course/'.$course->id.'/content/update', 'method' => 'post', 'id' => 'my-form', 'files' => 'true']) !!}
                    {!! Form::hidden('id', $data->id) !!}
                @endif       
                @if ($exist)
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="alert alert-info" role="alert">
                                <h3 class="alert-heading mb-2">Informasi!</h3>
                                <p>Jika Anda melakukan pembaruan materi ini, maka seluruh materi pada transaksi masing-masing peserta juga akan ikut diperbarui!</p>
                            </div>
                        </div>
                    </div>
                @endif     
                <div class="row mb-3">
                    <div class="col-md-2">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Urutan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {!! Form::text('order', $order, ['class' => $errors->has('order') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Urutan','autocomplete'=>"off", 'required']) !!}
                            </div>
                            {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-10">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Judul Materi <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {!! Form::text('title', null, ['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul Materi','autocomplete'=>"off", 'required']) !!}
                            </div>
                            {!! $errors->first('title', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Deskripsi <span class="text-danger">*</span></label>
                            <div class="ui left icon form swdh19">
                                {!! Form::textArea('description', null, ['class' => $errors->has('description') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore','autocomplete'=>"off", 'placeholder' => 'Deskripsi Materi', 'rows' => '5']) !!}
                            </div>
                            {!! $errors->first('description', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Tipe <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('type') is-invalid @enderror selection" style="width:100%">
                                {!! Form::select('type', ['video' => 'video', 'pdf' => 'pdf', 'ppt' => 'ppt', 'word' => 'word', 'iframe' => 'iframe'], null, ['class' => $errors->has('type') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Choose ..', 'required', 'id' => 'input-type']) !!}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach (['video' => 'video', 'pdf' => 'pdf', 'ppt' => 'ppt', 'word' => 'word', 'iframe' => 'iframe'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div id="v-file">
                            @if ($action == 'create')
                                <label class="form-label font-weight-bold">File Materi <span class="text-danger">*</span></label>
                            @else
                                <label class="form-label font-weight-bold">File Materi</label> <small>(Kosongkan jika tidak memperbarui)</small>
                            @endif
                            <div class="ui search focus">
                                <div class="ui left icon input swdh19">
                                    {!! Form::file('file', ['class' => $errors->has('file') ? 'form-control is-invalid' : 'form-control', 'id' => 'input-file']) !!}
                                </div>
                                <small class="text-muted">Unggah file dalam bentuk video/pdf/ppt/pptx/doc/docx, max 20 MB!</small>
                                {!! $errors->first('file', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                        <div id="v-link">
                            <div class="ui search focus">
                                <label class="form-label font-weight-bold">Link Iframe Materi <span class="text-danger">*</span></label>
                                <div class="ui left icon input swdh19">
                                    {!! Form::text('link', null, ['class' => $errors->has('link') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore','placeholder' => 'Link Iframe Materi', 'id' => 'input-link','autocomplete'=>"off"]) !!}
                                </div>
                                {!! $errors->first('link', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4" id="v-duration-iframe">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Durasi Iframe Materi <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {!! Form::text('duration_iframe', null, ['class' => $errors->has('duration_iframe') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore',  'placeholder' => 'Cth : 120', 'id' => 'input-duration-iframe','autocomplete'=>"off"]) !!}
                            </div>
                            <small class="text-muted">Detik</small>
                            {!! $errors->first('duration_iframe', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Submit</button>
                    <a class="btn btn-primary" href="{{ url('master/course/'.$course->id.'/content/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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

        setInterval(function () {
            var type = $('#input-type').val();
            if (type != '') {
                if (type == 'iframe') {
                    $('#v-file').hide();
                    $('#v-link').show();
                    $('#v-duration-iframe').show();
                    $('#input-file').prop('required', false);
                    $('#input-link').prop('required', true);
                    $('#input-duration-iframe').prop('required', true);
                } else {
                    $('#v-file').show();
                    $('#v-link').hide();
                    $('#v-duration-iframe').hide();
                    $('#input-file').prop('required', true);
                    $('#input-link').prop('required', false);
                    $('#input-duration-iframe').prop('required', false);
                }
            } else {
                $('#v-file').hide();
                $('#v-link').hide();
                $('#v-duration-iframe').hide();
                $('#input-file').prop('required', false);
                $('#input-link').prop('required', false);
                $('#input-duration-iframe').prop('required', false);
            }

            var act = '{{ $action }}';
            if (act == 'edit') {
                $('#input-file').prop('required', false);
            }
        }, 100);
    </script>
@endsection