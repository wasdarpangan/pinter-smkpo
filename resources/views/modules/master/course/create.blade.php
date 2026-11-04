@extends('layouts.app')

@section('title', $title.' Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> {{ $title }} Pembelajaran</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Pembelajaran</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {{ html()->form('POST', url('master/course/store'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('master/course/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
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
                            <label class="form-label font-weight-bold">Judul Pembelajaran <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul Pembelajaran', 'autocomplete' => "off"]) }}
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
                                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Pembelajaran', 'rows' => '5']) }}
                            </div>
                            {!! $errors->first('description', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Jenis Pembelajaran <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('type') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('type', ['One' => '1 Materi Pembelajaran', 'Many' => '> 1 Materi Pembelajaran'], null)->attributes(['class' => $errors->has('type') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'id' => 'input-type'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach (['One' => '1 Materi Pembelajaran', 'Many' => '> 1 Materi Pembelajaran'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        @if ($action == 'create')
                            <label class="form-label font-weight-bold">Gambar <span class="text-danger">*</span></label>
                        @else
                            <label class="form-label font-weight-bold">Gambar</label> <small>(Kosongkan jika tidak memperbarui)</small>
                        @endif
                        <div class="ui search focus">
                            <div class="ui left icon input swdh19">
                                {{ html()->file('image')->attributes(array_merge(['class' => $errors->has('image') ? 'form-control is-invalid' : 'form-control'], uploadPolicy()->attributes('course_image'))) }}
                            </div>
                            <small class="text-muted">{{ uploadPolicy()->hint('course_image') }} Ukuran dimensi rekomendasi 480X270 pixel! <a href="{{url('/')}}/img/default_image.png">Download Default Image</a></small>
                            {!! $errors->first('image', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Kategori <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('category_id') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('category_id', $list['category'], null)->attributes(['class' => $errors->has('category_id') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach ($list['category'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('category_id', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-3" id="form-jp">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Jam Pelajaran <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->number('lesson_hours', null)->attributes(['class' => $errors->has('lesson_hours') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Jam Pelajaran', 'autocomplete' => "off", 'id' => 'input-jp']) }}
                            </div>
                            {!! $errors->first('lesson_hours', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('master/course/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
                </div>
                {{ html()->closeModelForm() }}
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('asse/vendor/select2/css/select2.min.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/select2/js/select2.full.min.js') }}"></script>
    <script type="text/javascript">
        $(function() {
            $("#my-form").submit(function (e) {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                return true;
            });

            $('.select2').select2({
                width: '100%',
                placeholder: 'Pilih...',
            });
        });

        setInterval(function () {
            var itype = $('#input-type').val();
            if (itype == 'One') {
                $('#form-jp').show();
                $('#input-jp').prop('required', true);
            } else {
                $('#form-jp').hide();
                $('#input-jp').prop('required', false);
            }
        }, 100);
    </script>
@endsection
