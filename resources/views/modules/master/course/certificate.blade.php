@extends('layouts.app')

@section('title', 'Template Sertifikat')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pembelajaran</a></li>
            <li aria-current="page">Template Sertifikat</li>
        </ol>
        <h2 class="thm-page-header__title">Template Sertifikat</h2>
        <p class="thm-page-header__subtitle">{{ $data->title }}</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    {{ html()->modelForm($data, 'POST', url('master/course/certificate_update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    {{ html()->hidden('id', $data->id) }}
        @if ($data->certificate_bg)
            <div class="thm-form__section">
                <h3 class="thm-form__title">Preview Hasil Sertifikat Pembelajaran</h3>
                <p class="thm-form__desc">Pratinjau memakai background, spesimen TTD, dan penandatangan yang tersimpan saat ini.</p>
                <div class="thm-field">
                    <object
                        data="{{ url('master/course/certificate_preview?id='.$data->id) }}"
                        type="application/pdf"
                        width="100%"
                        height="500px"
                        aria-labelledby="PDF document"
                    >
                        <p>
                            Untuk melihat hasil pratinjau sertifikat,
                            <a href="{{ url('master/course/certificate_preview?id='.$data->id) }}" target="_blank" rel="noopener">Klik Disini.</a>
                        </p>
                    </object>
                </div>
            </div>
        @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">File sertifikat</h3>
            <p class="thm-form__desc">Background dan spesimen tanda tangan yang dicetak pada sertifikat.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="certificate_bg">File Background Sertifikat @if(!$data->certificate_bg) <span class="thm-field__req">*</span> @endif</label>
                    {{ html()->file('certificate_bg')->attributes(array_merge(['class' => $errors->has('certificate_bg') ? 'form-control is-invalid' : 'form-control', 'id' => 'certificate_bg'], uploadPolicy()->attributes('certificate_bg'))) }}
                    <small class="thm-field__hint">{{ uploadPolicy()->hint('certificate_bg') }} Ukuran dimensi 3508×2480 pixel.</small>
                    @error('certificate_bg')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="certificate_sign">File Spesimen TTD @if(!$data->certificate_bg) <span class="thm-field__req">*</span> @endif</label>
                    {{ html()->file('certificate_sign')->attributes(array_merge(['class' => $errors->has('certificate_sign') ? 'form-control is-invalid' : 'form-control', 'id' => 'certificate_sign'], uploadPolicy()->attributes('certificate_sign'))) }}
                    @include('partials.upload-hint', ['point' => 'certificate_sign'])
                    @error('certificate_sign')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Penandatangan</h3>
            <p class="thm-form__desc">Nama dan jabatan yang tercetak di bawah tanda tangan.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="certificate_signer_position">Jabatan Penandatangan Sertifikat <span class="thm-field__req">*</span></label>
                    {{ html()->text('certificate_signer_position', null)->attributes(['class' => $errors->has('certificate_signer_position') ? 'form-control is-invalid' : 'form-control', 'id' => 'certificate_signer_position', 'placeholder' => 'Cth : Direktur Pengawasan Peredaran Pangan Olahan']) }}
                    @error('certificate_signer_position')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="certificate_signer_name">Nama Penandatangan Sertifikat <span class="thm-field__req">*</span></label>
                    {{ html()->text('certificate_signer_name', null)->attributes(['class' => $errors->has('certificate_signer_name') ? 'form-control is-invalid' : 'form-control', 'id' => 'certificate_signer_name', 'placeholder' => 'Cth : Dr. John Doe, S.Farm., M.Farm.']) }}
                    @error('certificate_signer_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/master/course/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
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
