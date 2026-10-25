@extends('layouts.app')

@section('title', 'Template Sertifikat')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Template Sertifikat</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form Template Sertifikat > {{ $data->title }}</h2>
            </div>
            <div class="statement_content">
                {{ html()->modelForm($data, 'POST', url('master/course/certificate_update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                {{ html()->hidden('id', $data->id) }}
                @if ($data->certificate_bg)
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <span class="font-weight-bold">Preview Hasil Sertifikat Pembelajaran</span>
                            <object
                                data="{{ url('master/course/certificate_preview?id='.$data->id) }}"
                                type="application/pdf"
                                width="100%"
                                height="500px"
                                aria-labelledby="PDF document"
                            >
                                <p>
                                    Untuk melihat hasil pratinjau sertifikat, 
                                    <a href="{{ url('master/course/certificate_preview?id='.$data->id) }}" target="_blank">Klik Disini.</a>
                                </p>
                            </object>
                        </div>
                    </div>
                @endif
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">File Background Sertifikat @if(!$data->certificate_bg) <span class="text-danger">*</span> @endif</label>
                            <div class="ui left icon input swdh19">
                                {{ html()->file('certificate_bg')->attributes(['class' => $errors->has('certificate_bg') ? 'form-control is-invalid' : 'form-control', 'accept' => 'image/jpeg, image/jpg, image/png']) }}
                            </div>
                            <small class="text-muted">Upload file dalam bentuk jpg/jpeg/png, max 5120 KB, ukuran dimensi 3508×2480 pixel!</small>
                            {!! $errors->first('certificate_bg', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">File Spesimen TTD @if(!$data->certificate_bg) <span class="text-danger">*</span> @endif</label>
                            <div class="ui left icon input swdh19">
                                {{ html()->file('certificate_sign')->attributes(['class' => $errors->has('certificate_sign') ? 'form-control is-invalid' : 'form-control', 'accept' => 'image/jpeg, image/jpg, image/png']) }}
                            </div>
                            <small class="text-muted">Upload file dalam bentuk jpg/jpeg/png, max 512 KB!</small>
                            {!! $errors->first('certificate_sign', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Jabatan Penandatangan Sertifikat <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('certificate_signer_position', null)->attributes(['class' => $errors->has('certificate_signer_position') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Cth : Direktur Pengawasan Peredaran Pangan Olahan']) }}
                            </div>
                            {!! $errors->first('certificate_signer_position', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Nama Penandatangan Sertifikat <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('certificate_signer_name', null)->attributes(['class' => $errors->has('certificate_signer_name') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Cth : Dr. John Doe, S.Farm., M.Farm.']) }}
                            </div>
                            {!! $errors->first('certificate_signer_name', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('/master/course/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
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
