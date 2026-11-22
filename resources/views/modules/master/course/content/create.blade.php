@extends('layouts.app')

@section('title', $title.' Materi')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            @if (!empty($course->course_id))
                <li><a href="{{ url('master/course/'.$course->course_id.'/sub/index') }}">Sub Pembelajaran</a></li>
            @endif
            <li><a href="{{ url('master/course/'.$course->id.'/content/index') }}">{{ $course->title }}</a></li>
            <li aria-current="page">{{ $title }} Materi</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Materi</h2>
        <p class="thm-page-header__subtitle">Materi pembelajaran pada {{ $course->title }}.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/course/'.$course->id.'/content/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/course/'.$course->id.'/content/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        @if ($exist)
            <div class="thm-form__section pb-3">
                <div class="alert alert-info mb-0" role="alert">
                    <h3 class="alert-heading mb-2">Informasi!</h3>
                    <p class="mb-0">Jika Anda melakukan pembaruan materi ini, maka seluruh materi pada transaksi masing-masing peserta juga akan ikut diperbarui!</p>
                </div>
            </div>
        @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi materi</h3>
            <p class="thm-form__desc">Urutan menentukan posisi materi di halaman belajar peserta.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="order">Urutan <span class="thm-field__req">*</span></label>
                    {{ html()->text('order', $order)->attributes(['class' => $errors->has('order') ? 'form-control is-invalid' : 'form-control', 'id' => 'order', 'placeholder' => 'Urutan', 'autocomplete' => "off", 'required']) }}
                    @error('order')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="title">Judul Materi <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Judul Materi', 'autocomplete' => "off", 'required']) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="description">Deskripsi <span class="thm-field__req">*</span></label>
                    {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'form-control is-invalid' : 'form-control', 'id' => 'description', 'autocomplete' => "off", 'placeholder' => 'Deskripsi Materi', 'rows' => '5']) }}
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Berkas materi</h3>
            <p class="thm-form__desc">Pilih tipe materi. Video, pdf, ppt, dan word diunggah sebagai berkas; iframe memakai tautan dan durasi.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="input-type-prop">Tipe <span class="thm-field__req">*</span></label>
                    {{ html()->select('type', ['video' => 'video', 'pdf' => 'pdf', 'ppt' => 'ppt', 'word' => 'word', 'iframe' => 'iframe'], null)->attributes(['class' => $errors->has('type') ? 'custom-select is-invalid' : 'custom-select', 'required', 'id' => 'input-type-prop'])->placeholder('Pilih ...') }}
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field" id="v-file">
                    @if ($action == 'create')
                        <label class="thm-field__label" for="input-file-prop">Dokumen Materi <span class="thm-field__req">*</span></label>
                    @else
                        <label class="thm-field__label" for="input-file-prop">Dokumen Materi</label>
                    @endif
                    {{ html()->file('file')->attributes(['class' => $errors->has('file') ? 'form-control is-invalid' : 'form-control', 'id' => 'input-file-prop']) }}
                    <small class="thm-field__hint" id="filetype-label">Pilih jenis materi terlebih dahulu.</small>
                    @if ($action != 'create')
                        <small class="thm-field__hint mt-1">Kosongkan jika tidak memperbarui.
                            @if ($data->file)
                                <a href="{{ url('master/course/'.$course->id.'/content/file?id='.$data->id) }}" target="_blank" rel="noopener"><i class="uil uil-file-download" aria-hidden="true"></i> Lihat dokumen saat ini</a>
                            @endif
                        </small>
                    @endif
                    @error('file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field" id="v-link">
                    <label class="thm-field__label" for="input-link-prop">Tautan Iframe Materi <span class="thm-field__req">*</span></label>
                    {{ html()->text('link', null)->attributes(['class' => $errors->has('link') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Link Iframe Materi', 'id' => 'input-link-prop', 'autocomplete' => "off"]) }}
                    @error('link')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field" id="v-duration-iframe">
                    <label class="thm-field__label" for="input-duration-iframe-prop">Durasi Iframe Materi <span class="thm-field__req">*</span></label>
                    {{ html()->text('duration_iframe', $duration_iframe)->attributes(['class' => $errors->has('duration_iframe') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Cth : 120', 'id' => 'input-duration-iframe-prop', 'autocomplete' => "off"]) }}
                    <small class="thm-field__hint">Dalam menit.</small>
                    @error('duration_iframe')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('master/course/'.$course->id.'/content/index') }}">Batal</a>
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
