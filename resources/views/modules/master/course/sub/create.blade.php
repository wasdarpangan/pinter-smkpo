@extends('layouts.app')

@section('title', $title.' Sub Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> {{ $title }} Pembelajaran</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Sub Pembelajaran > {{ $course->title }}</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {{ html()->form('POST', url('master/course/'.$course->id.'/sub/store'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/sub/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $data->id) }}
                @endif
                <div class="row mb-3">
                    <div class="col-md-2">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Urutan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('order', $order)->attributes(['class' => $errors->has('order') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Urutan', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-10">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Judul Sub Pembelajaran <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul Sub Pembelajaran', 'autocomplete' => "off"]) }}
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
                                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Sub Pembelajaran', 'rows' => '5']) }}
                            </div>
                            {!! $errors->first('description', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Ada Kuis? <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('has_quiz') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('has_quiz', ['Ya' => 'Ya', 'Tidak' => 'Tidak'], $has_quiz)->attributes(['class' => $errors->has('has_quiz') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach (['Ya' => 'Ya', 'Tidak' => 'Tidak'] as $key => $item)
                                        <div class="item" data-value="{{ $key }}">{{ $item }}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('has_quiz', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        @if ($action == 'create')
                            <label class="form-label font-weight-bold">Gambar <span class="text-danger">*</span></label>
                        @else
                            <label class="form-label font-weight-bold">Gambar</label> <small>(Kosongkan jika tidak memperbarui)</small>
                        @endif
                        <div class="ui search focus">
                            <div class="ui left icon input swdh19">
                                {{ html()->file('image')->attributes(['class' => $errors->has('image') ? 'form-control is-invalid' : 'form-control', 'accept' => 'image/png, image/jpg, image/jpeg']) }}
                            </div>
                            <small class="text-muted">Upload file dalam bentuk jpg/jpeg/png, max 300 KB,ukuran dimensi rekomendasi 480X270 pixel! <a href="{{url('/')}}/img/default_image.png">Download Gambar Default</a></small>
                            {!! $errors->first('image', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Jam Pelajaran</label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('lesson_hours', null)->attributes(['class' => $errors->has('lesson_hours') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Jam Pelajaran', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('lesson_hours', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('master/course/'.$course->id.'/sub/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
