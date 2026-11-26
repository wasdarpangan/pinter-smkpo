@extends('layouts.app')

@section('title', $title.' Pembelajaran')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pembelajaran</a></li>
            <li aria-current="page">{{ $title }}</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Pembelajaran</h2>
        <p class="thm-page-header__subtitle">Lengkapi informasi pembelajaran sebelum menambahkan materi dan bank soal.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    @if ($action == 'create')
        {{ html()->form('POST', url('master/course/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
    @else
        {{ html()->modelForm($data, 'POST', url('master/course/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->acceptsFiles()->open() }}
        {{ html()->hidden('id', $data->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Informasi utama</h3>
            <p class="thm-form__desc">Ditampilkan di katalog Pelatihan.</p>
            <div class="thm-form__grid">
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="title">Judul Pembelajaran <span class="thm-field__req">*</span></label>
                    {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'form-control is-invalid' : 'form-control', 'id' => 'title', 'placeholder' => 'Judul Pembelajaran', 'autocomplete' => "off"]) }}
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="category_id">Kategori <span class="thm-field__req">*</span></label>
                    {{ html()->select('category_id', $list['category'], null)->attributes(['class' => $errors->has('category_id') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'category_id'])->placeholder('Pilih kategori') }}
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="order">Urutan <span class="thm-field__req">*</span></label>
                    {{ html()->text('order', $order)->attributes(['class' => $errors->has('order') ? 'form-control is-invalid' : 'form-control', 'id' => 'order', 'placeholder' => 'Urutan', 'autocomplete' => "off"]) }}
                    <small class="thm-field__hint">Urutan tampil di daftar pembelajaran.</small>
                    @error('order')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="description">Deskripsi <span class="thm-field__req">*</span></label>
                    {{ html()->textarea('description', null)->attributes(['class' => $errors->has('description') ? 'form-control is-invalid' : 'form-control', 'id' => 'description', 'autocomplete' => "off", 'placeholder' => 'Ringkasan isi pembelajaran', 'rows' => '5']) }}
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Jenis dan gambar sampul</h3>
            <p class="thm-form__desc">Pembelajaran dengan lebih dari 1 materi dikelola lewat Sub Pembelajaran.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="input-type">Jenis Pembelajaran <span class="thm-field__req">*</span></label>
                    {{ html()->select('type', ['One' => '1 Materi Pembelajaran', 'Many' => '> 1 Materi Pembelajaran'], null)->attributes(['class' => $errors->has('type') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'input-type'])->placeholder('Pilih jenis') }}
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field" id="form-jp">
                    <label class="thm-field__label" for="input-jp">Jam Pelajaran <span class="thm-field__req">*</span></label>
                    {{ html()->number('lesson_hours', null)->attributes(['class' => $errors->has('lesson_hours') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Jam Pelajaran', 'autocomplete' => "off", 'id' => 'input-jp']) }}
                    @error('lesson_hours')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    @if ($action == 'create')
                        <label class="thm-field__label" for="image">Gambar <span class="thm-field__req">*</span></label>
                    @else
                        <label class="thm-field__label" for="image">Gambar</label>
                    @endif
                    {{ html()->file('image')->attributes(array_merge(['class' => $errors->has('image') ? 'form-control is-invalid' : 'form-control', 'id' => 'image'], uploadPolicy()->attributes('course_image'))) }}
                    <small class="thm-field__hint">@if ($action != 'create')Kosongkan jika tidak memperbarui. @endif{{ uploadPolicy()->hint('course_image') }} Ukuran dimensi rekomendasi 480X270 pixel! <a href="{{url('/')}}/img/default_image.png">Download Default Image</a></small>
                    @error('image')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        @php($recertOn = old('recertification_required', (isset($data) && $data->recertification_months) ? '1' : '0') === '1')
        <div class="thm-form__section">
            <h3 class="thm-form__title">Wajib diambil ulang</h3>
            <p class="thm-form__desc">Atur apakah peserta yang sudah lulus wajib mengambil ulang pelatihan ini secara berkala.</p>
            <div class="thm-form__grid">
                <div class="thm-field thm-field--full">
                    <span class="thm-field__label" id="recert-label">Wajib diambil ulang</span>
                    <div role="radiogroup" aria-labelledby="recert-label">
                        <div class="custom-control custom-radio">
                            <input type="radio" class="custom-control-input" id="recert-off" name="recertification_required" value="0" @checked(!$recertOn)>
                            <label class="custom-control-label" for="recert-off">Tidak. Lulus sekali = selesai (perilaku saat ini).</label>
                        </div>
                        <div class="custom-control custom-radio">
                            <input type="radio" class="custom-control-input" id="recert-on" name="recertification_required" value="1" @checked($recertOn)>
                            <label class="custom-control-label" for="recert-on">Ya, setiap beberapa bulan. Dihitung dari tanggal sertifikat terbit.</label>
                        </div>
                    </div>
                    @error('recertification_required')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field" id="form-recert-months">
                    <label class="thm-field__label" for="recertification_months">Setiap (bulan) <span class="thm-field__req">*</span></label>
                    {{ html()->number('recertification_months', null)->attributes(['class' => $errors->has('recertification_months') ? 'form-control is-invalid' : 'form-control', 'id' => 'recertification_months', 'min' => \App\Services\Learning\Recertification::MIN_MONTHS, 'max' => \App\Services\Learning\Recertification::MAX_MONTHS, 'step' => 1, 'placeholder' => 'Contoh: 3']) }}
                    <small class="thm-field__hint">{{ \App\Services\Learning\Recertification::MIN_MONTHS }}–{{ \App\Services\Learning\Recertification::MAX_MONTHS }} bulan. Contoh: sertifikat terbit 26 November 2026 dengan nilai 3 → status "Wajib Diulang" mulai 26 Februari 2027. Sertifikat yang terbit sebelum pengaturan ini diaktifkan dihitung mulai tanggal aktivasi. Mengubah nilai hanya berlaku untuk sertifikat yang terbit berikutnya. Nomor sertifikat lama tetap berlaku.</small>
                    @error('recertification_months')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('master/course/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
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

        function toggleRecertification() {
            var on = $('#recert-on').is(':checked');
            $('#form-recert-months').toggle(on);
            $('#recertification_months').prop('required', on);
        }
        $(function() {
            $('input[name="recertification_required"]').on('change', toggleRecertification);
            toggleRecertification();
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
