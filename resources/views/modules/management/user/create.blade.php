@extends('layouts.app')

@section('title', $title.' Pengguna')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li><a href="{{ url('management/user/index') }}">Pengguna</a></li>
            <li aria-current="page">{{ $title }}</li>
        </ol>
        <h2 class="thm-page-header__title">{{ $title }} Pengguna</h2>
        <p class="thm-page-header__subtitle">Lengkapi data akun pengguna aplikasi {{ config('app.name') }}. Isian bertanda <span class="thm-field__req">*</span> wajib diisi.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    @if ($title == 'Tambah')
        {{ html()->form('POST', url('management/user/store'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
    @else
        {{ html()->modelForm($user, 'POST', url('management/user/update'))->attributes(['id' => 'my-form', 'class' => 'thm-form'])->open() }}
        {{ html()->hidden('id', $user->id) }}
    @endif
        <div class="thm-form__section">
            <h3 class="thm-form__title">Akun</h3>
            <p class="thm-form__desc">Dipakai untuk masuk ke aplikasi dan menerima notifikasi.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="phone_number">Nomor WhatsApp <span class="thm-field__req">*</span></label>
                    {{ html()->text('phone_number', null)->attributes(['class' => $errors->has('phone_number') ? 'form-control is-invalid' : 'form-control', 'id' => 'phone_number', 'placeholder' => 'Contoh: 081234432567', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)', 'autocomplete' => "off"]) }}
                    <small class="thm-field__hint">Nomor WhatsApp yang masih aktif, dipakai sebagai media notifikasi. <a href="javascript:void(0);" data-toggle="modal" data-target="#waInformation">Info</a></small>
                    @error('phone_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="email">Email <span class="thm-field__req">*</span></label>
                    {{ html()->text('email', null)->attributes(['class' => $errors->has('email') ? 'form-control is-invalid' : 'form-control', 'id' => 'email', 'placeholder' => 'Email aktif', 'autocomplete' => "off"]) }}
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @if ($title == 'Tambah')
                    <div class="thm-field">
                        <label class="thm-field__label" for="myPassword">Kata Sandi <span class="thm-field__req">*</span></label>
                        <div class="thm-password">
                            {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Kata Sandi', 'autocomplete' => "off", 'id' => 'myPassword']) }}
                            <button type="button" class="thm-password__toggle" data-password-toggle="myPassword" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                        </div>
                        <small class="thm-field__hint">Minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;).</small>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @else
                    <div class="thm-field">
                        <label class="thm-field__label" for="myPassword">Kata Sandi</label>
                        <div class="thm-password">
                            {{ html()->password('new_password')->attributes(['class' => $errors->has('new_password') ? 'form-control is-invalid' : 'form-control', 'placeholder' => 'Kosongi jika tidak ganti kata sandi', 'autocomplete' => "off", 'id' => 'myPassword']) }}
                            <button type="button" class="thm-password__toggle" data-password-toggle="myPassword" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
                        </div>
                        <small class="thm-field__hint">Kosongkan jika tidak mengganti kata sandi. Minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;).</small>
                        @error('new_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif
                <div class="thm-field">
                    <label class="thm-field__label" for="role">Peran <span class="thm-field__req">*</span></label>
                    {{ html()->select('role', $list['role'], null)->attributes(['class' => $errors->has('role') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'role'])->placeholder('Pilih peran') }}
                    @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Data diri</h3>
            <p class="thm-form__desc">Sesuai identitas resmi pengguna.</p>
            <div class="thm-form__grid">
                <div class="thm-field">
                    <label class="thm-field__label" for="name">Nama Lengkap <span class="thm-field__req">*</span></label>
                    {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'form-control is-invalid' : 'form-control', 'id' => 'name', 'placeholder' => 'Nama Lengkap', 'autocomplete' => "off"]) }}
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="nik">NIK <span class="thm-field__req">*</span></label>
                    {{ html()->text('nik', null)->attributes(['class' => $errors->has('nik') ? 'form-control is-invalid' : 'form-control', 'id' => 'nik', 'placeholder' => 'Nomor Induk Kependudukan (NIK)', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)', 'autocomplete' => "off"]) }}
                    @error('nik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="address">Alamat Lengkap <span class="thm-field__req">*</span></label>
                    {{ html()->text('address', null)->attributes(['class' => $errors->has('address') ? 'form-control is-invalid' : 'form-control', 'id' => 'address', 'placeholder' => 'Alamat Lengkap', 'autocomplete' => "off"]) }}
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__section">
            <h3 class="thm-form__title">Pendaftaran dan instansi</h3>
            <p class="thm-form__desc">Jenis pendaftaran serta perusahaan atau instansi tempat pengguna bekerja.</p>
            <div class="thm-form__grid">
                <div class="thm-field thm-field--full">
                    <label class="thm-field__label" for="type">Tipe Pendaftaran <span class="thm-field__req">*</span></label>
                    {{ html()->select('type', $list['type_regis'], null)->attributes(['class' => $errors->has('type') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'type'])->placeholder('Pilih jenis pendaftaran') }}
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="company_name">Nama Perusahaan <span class="thm-field__req">*</span></label>
                    {{ html()->text('company_name', null)->attributes(['class' => $errors->has('company_name') ? 'form-control is-invalid' : 'form-control', 'id' => 'company_name', 'placeholder' => 'Nama Perusahaan', 'autocomplete' => "off"]) }}
                    @error('company_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="thm-field">
                    <label class="thm-field__label" for="position">Jabatan <span class="thm-field__req">*</span></label>
                    {{ html()->text('position', null)->attributes(['class' => $errors->has('position') ? 'form-control is-invalid' : 'form-control', 'id' => 'position', 'placeholder' => 'Jabatan', 'autocomplete' => "off"]) }}
                    @error('position')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="thm-form__actions">
            <a class="btn btn-secondary" href="{{ url('management/user/index') }}">Batal</a>
            <button class="btn btn-primary" type="submit" id="btn-submit"><i class="uil uil-check" aria-hidden="true"></i> Simpan</button>
        </div>
    {{ html()->closeModelForm() }}
</div>

<div class="modal fade" id="passwordInformation" tabindex="-1" aria-labelledby="passwordInformationLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="passwordInformationLabel">Ketentuan Password</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-left">
                <div class="new-section-block">
                    Password minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;)!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="waInformation" tabindex="-1" aria-labelledby="waInformationLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="waInformationLabel">Kegunaan Nomor WhatsApp</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-left">
                <div class="new-section-block">
                    Nomor ini akan digunakan sebagai media notifikasi!<br>
                    Contoh penulisan Nomor WhatsApp yang benar : <strong>081234432567</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')

@endsection

@section('js')
    <script src="{{ asset('asse/js/custom.js') }}"></script>  
    <script type="text/javascript">
        $(function() {
            $("#my-form").submit(function (e) {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                return true;
            });
        });

        // Show/hide password button next to the field.
        $('[data-password-toggle]').on('click', function () {
            var input = document.getElementById($(this).data('password-toggle'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $(this).attr('aria-pressed', show ? 'true' : 'false')
                .attr('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi')
                .find('i').toggleClass('uil-eye', !show).toggleClass('uil-eye-slash', show);
        });
    </script>
@endsection
