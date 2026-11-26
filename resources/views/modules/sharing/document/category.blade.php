@extends('layouts.app')

@section('title', $title.' Kategori Dokumen')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Informasi SMKPO</li>
            <li><a href="{{ url('/sharing/document/index') }}">Dokumen</a></li>
            <li aria-current="page">{{ $title }} Kategori</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Kategori Dokumen</h2>
        <p class="thm-page-header__subtitle">Kategori menjadi folder dokumen di Pusat Informasi.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap">
    @if ($action == 'category')
        {{ html()->form('POST', url('sharing/document/store-category'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $parent_id) }}
    @else
        {{ html()->modelForm($data, 'POST', url('sharing/document/update-category'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi kategori</h3>
            <p class="thm-form__desc">Nama folder dan jenis kategorinya.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="title">Nama Dokumen <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Contoh: Peraturan BPOM', 'autocomplete' => "off"]) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="category">Kategori <span class="thm-field__req">*</span></label>
                    {{ html()->select('category', $list['category'], null)->attributes(['class' => $errors->has('category') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'category'])->placeholder('Pilih kategori') }}
                    @error('category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <ul class="thm-field__hint small text-muted pl-3 mt-2 mb-0" id="category-help">
                        <li><strong>Public</strong>: link file langsung (<code>/storage/sharing/…</code>) dapat dibuka tanpa login, seperti sebelumnya. Halaman Informasi SMKPO tetap wajib login.</li>
                        <li><strong>&#128274; Private</strong>: file hanya dapat dibuka lewat halaman Informasi SMKPO setelah login. Link file langsung tidak berlaku.</li>
                        <li>Sub folder dan dokumen di dalam folder Private selalu Private, walaupun kategorinya Public.</li>
                    </ul>
                    @if (!empty($access['parent_private']))
                        <p class="small text-warning mt-2 mb-0">Folder induk berkategori Private, sehingga isi folder ini tetap Private apa pun pilihan kategorinya.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('/sharing/document/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        $(function() {
            // Number of files whose access changes when switching to Private (0) or Public (1).
            var accessChange = @json(isset($access) ? ['0' => $access['to_private'], '1' => $access['to_public']] : null);
            var initialCategory = $('#category').val();
            var confirmed = false;

            function lock() {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
            }

            $("#my-form").submit(function (e) {
                var selected = $('#category').val();
                var count = accessChange && selected !== initialCategory ? (accessChange[selected] || 0) : 0;
                if (!confirmed && count > 0) {
                    e.preventDefault();
                    var text = selected === '0'
                        ? 'Mengubah kategori menjadi Private akan memindahkan ' + count + ' dokumen (termasuk sub folder) ke penyimpanan privat. Link langsung yang sudah dibagikan sebelumnya akan berhenti berfungsi. Lanjutkan?'
                        : 'Mengubah kategori menjadi Public akan membuat ' + count + ' dokumen (termasuk sub folder) dapat dibuka lewat link langsung tanpa login. Lanjutkan?';
                    var form = this;
                    var proceed = function () { confirmed = true; lock(); form.submit(); };
                    if (window.Swal) {
                        Swal.fire({
                            title: 'Ubah akses dokumen?',
                            text: text,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, lanjutkan',
                            cancelButtonText: 'Batal',
                            reverseButtons: true
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                proceed();
                            }
                        });
                    } else if (window.confirm(text)) {
                        proceed();
                    }
                    return false;
                }
                lock();
                return true;
            });
        });
    </script>
@endsection
