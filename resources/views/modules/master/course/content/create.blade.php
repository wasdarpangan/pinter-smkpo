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
                    {{ html()->form('POST', url('master/course/'.$course->id.'/content/store'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/content/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $data->id) }}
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
                                {{ html()->text('order', $order)->attributes(['class' => $errors->has('order') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Urutan', 'autocomplete' => "off", 'required']) }}
                            </div>
                            {!! $errors->first('order', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-10">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Judul Materi <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul Materi', 'autocomplete' => "off", 'required']) }}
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
                                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Materi', 'rows' => '5']) }}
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
                                {{ html()->select('type', ['video' => 'video', 'pdf' => 'pdf', 'ppt' => 'ppt', 'word' => 'word', 'iframe' => 'iframe'], null)->attributes(['class' => $errors->has('type') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'required', 'id' => 'input-type-prop'])->placeholder('Choose ..') }}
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
                                <label class="form-label font-weight-bold">Dokumen Materi <span class="text-danger">*</span></label>
                            @else
                                <label class="form-label font-weight-bold">Dokumen Materi</label> <small>(Kosongkan jika tidak memperbarui)</small>
                                @if ($data->file)
                                    <a href="{{ url('master/course/'.$course->id.'/content/file?id='.$data->id) }}" class="btn btn-sm btn-success" target="_blank" rel="noopener"><i class="fa fa-download"></i></a>
                                @endif
                            @endif
                            <div class="ui search focus">
                                <div class="ui left icon input swdh19">
                                    {{ html()->file('file')->attributes(['class' => $errors->has('file') ? 'form-control is-invalid' : 'form-control', 'id' => 'input-file-prop']) }}
                                </div>
                                <small class="text-muted" id="filetype-label">Pilih jenis materi terlebih dahulu.</small>
                                {!! $errors->first('file', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                        <div id="v-link">
                            <div class="ui search focus">
                                <label class="form-label font-weight-bold">Tautan Iframe Materi <span class="text-danger">*</span></label>
                                <div class="ui left icon input swdh19">
                                    {{ html()->text('link', null)->attributes(['class' => $errors->has('link') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Link Iframe Materi', 'id' => 'input-link-prop', 'autocomplete' => "off"]) }}
                                </div>
                                {!! $errors->first('link', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4" id="v-duration-iframe">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Durasi Iframe Materi <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('duration_iframe', $duration_iframe)->attributes(['class' => $errors->has('duration_iframe') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Cth : 120', 'id' => 'input-duration-iframe-prop', 'autocomplete' => "off"]) }}
                            </div>
                            <small class="text-muted">Menit</small>
                            {!! $errors->first('duration_iframe', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('master/course/'.$course->id.'/content/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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

        setInterval(function () {
            var ftype = $('#input-type-prop').val();
            if (ftype != '') {
                if (ftype == 'iframe') {
                    $('#v-file').hide();
                    $('#v-link').show();
                    $('#v-duration-iframe').show();
                    $('#input-file-prop').prop('required', false);
                    $('#input-link-prop').prop('required', true);
                    $('#input-duration-iframe-prop').prop('required', true);
                } else {
                    $('#v-file').show();
                    $('#v-link').hide();
                    $('#v-duration-iframe').hide();
                    $('#input-file-prop').prop('required', true);
                    $('#input-link-prop').prop('required', false);
                    $('#input-duration-iframe-prop').prop('required', false);
                }
            } else {
                $('#v-file').hide();
                $('#v-link').hide();
                $('#v-duration-iframe').hide();
                $('#input-file-prop').prop('required', false);
                $('#input-link-prop').prop('required', false);
                $('#input-duration-iframe-prop').prop('required', false);
            }

            // Format dan ukuran mengikuti Pengaturan -> Batas Upload (sama dengan validasi server).
            var uploadLimits = {!! json_encode(['video' => uploadPolicy()->attributes('content_video'), 'pdf' => uploadPolicy()->attributes('content_pdf'), 'ppt' => uploadPolicy()->attributes('content_ppt'), 'word' => uploadPolicy()->attributes('content_word')], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
            var limit = uploadLimits[ftype];
            var $file = $('#input-file-prop');
            if (limit) {
                $('#filetype-label').text(limit['data-upload-hint']);
                $file.attr('accept', limit['accept'])
                    .attr('data-upload-max-kb', limit['data-upload-max-kb'])
                    .attr('data-upload-extensions', limit['data-upload-extensions'])
                    .attr('data-upload-hint', limit['data-upload-hint']);
            } else {
                $('#filetype-label').text('Pilih jenis materi terlebih dahulu.');
                $file.removeAttr('accept').removeAttr('data-upload-max-kb').removeAttr('data-upload-extensions').removeAttr('data-upload-hint');
            }

            var fact = '{{ $action }}';
            if (fact == 'edit') {
                $('#input-file-prop').prop('required', false);
            }
        }, 100);
    </script>
@endsection
