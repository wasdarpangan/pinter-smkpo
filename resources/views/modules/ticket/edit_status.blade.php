@extends('layouts.app')

@section('title', 'Ubah Status Tiket Pelaporan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-calendar-alt"></i> Ubah Status Tiket Pelaporan</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form Ubah Status Tiket Pelaporan</h2>
            </div>
            <div class="statement_content">
                {{ html()->modelForm($data, 'POST', url('ticket/update_status'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                {{ html()->hidden('id', $data->id) }}
                <div class="row mb-3">
                    <div class="col-md-12">
                        <span class="font-weight-bold">Judul</span>
                        <p>{{ $data->subject }}</p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <span class="font-weight-bold">Deskripsi</span>
                        <p><?php echo nl2br($data->description) ?></p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <span class="font-weight-bold">Kode</span>
                        <p>{{ $data->code }}</p>
                    </div>
                    <div class="col-md-6">
                        <span class="font-weight-bold">Dokumen Pendukung</span>
                        <p>
                            @if ($data->file_support)
                                <a href="{{ url('storage/'.$data->file_support) }}" class="btn btn-sm btn-success" target="_blank"><i class="fa fa-download"></i></a>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Status <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('status') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('status', ['OPEN' => 'OPEN', 'ON_PROCESS' => 'ON_PROCESS', 'DONE' => 'DONE'], null)->attributes(['class' => $errors->has('status') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach (['OPEN' => 'OPEN', 'ON_PROCESS' => 'ON_PROCESS', 'DONE' => 'DONE'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('status', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Hasil Tindak Lanjut</label>
                            <div class="ui left icon form swdh19">
                                {{ html()->textarea('respond', null)->attributes(['class' => $errors->has('respond') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'autocomplete' => "off", 'placeholder' => 'Hasil Tindak Lanjut', 'rows' => '5']) }}
                            </div>
                            {!! $errors->first('respond', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('ticket/list') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
