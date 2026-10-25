@extends('layouts.app')

@section('title', $title.' Tiket Pelaporan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> {{ $title }} Tiket Pelaporan</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Tiket Pelaporan</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'create')
                    {{ html()->form('POST', url('ticket/store'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                @else
                    {{ html()->modelForm($data, 'POST', url('ticket/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $data->id) }}
                @endif
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Judul <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('subject', null)->attributes(['class' => $errors->has('subject') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Judul', 'autocomplete' => "off", 'required']) }}
                            </div>
                            {!! $errors->first('subject', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Deskripsi Pelaporan <span class="text-danger">*</span></label>
                            <div class="ui left icon form swdh19">
                                {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Pelaporan', 'rows' => '5']) }}
                            </div>
                            {!! $errors->first('description', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div id="v-file">
                            @if ($action == 'create')
                                <label class="form-label font-weight-bold">Dokumen Pendukung <span class="text-danger">*</span></label>
                            @else
                                <label class="form-label font-weight-bold">Dokumen Pendukung</label> <small>(Kosongkan jika tidak memperbarui)</small>
                                @if ($data->file_support)
                                    <a href="{{ url('storage/'.$data->file_support) }}" class="btn btn-sm btn-success" target="_blank"><i class="fa fa-download"></i></a>
                                @endif
                            @endif
                            <div class="ui search focus">
                                <div class="ui left icon input swdh19">
                                    {{ html()->file('file_support')->attributes(['class' => $errors->has('file_support') ? 'form-control is-invalid' : 'form-control', 'accept' => 'application/pdf,image/jpeg,image/jpg,image/png']) }}
                                </div>
                                <small class="text-muted">Upload file dalam bentuk <span id="filetype-label">pdf/jpg/jpeg/png</span>, max 5 MB!</small>
                                {!! $errors->first('file_support', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('ticket/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
