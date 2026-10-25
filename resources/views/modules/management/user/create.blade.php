@extends('layouts.app')

@section('title', 'Daftar Pengguna')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-users-alt"></i> Daftar Pengguna</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Pengguna Aplikasi {{ config('app.name') }}</h2>
            </div>
            <div class="statement_content">
                @if ($title == 'Tambah')
                    {{ html()->form('POST', url('management/user/store'))->attributes(['id' => 'my-form'])->open() }}
                @else
                    {{ html()->modelForm($user, 'POST', url('management/user/update'))->attributes(['id' => 'my-form'])->open() }}
                    {{ html()->hidden('id', $user->id) }}
                @endif
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Nomor WhatsApp <span class="text-danger">*</span> <a href="javascript:void(0);" class="ml-2"  data-toggle="modal" data-target="#waInformation"><i class="fas fa-info-circle"></i></a></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('phone_number', null)->attributes(['class' => $errors->has('phone_number') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nomor WhatsApp Yang Masih Aktif', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Email <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('email', null)->attributes(['class' => $errors->has('email') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Email Aktif', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('email', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    @if ($title == 'Tambah')
                        <div class="col-md-4">
                            <div class="ui search focus">
                                <label class="form-label font-weight-bold">Kata Sandi <span class="text-danger">*</span> <a href="javascript:void(0);" class="ml-2"  data-toggle="modal" data-target="#passwordInformation"><i class="fas fa-info-circle"></i></a></label>
                                <div class="ui left icon input swdh19">
                                    {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kata Sandi', 'autocomplete' => "off", 'id' => 'myPassword']) }}
                                </div>
                                <div class="ui form mt-2 checkbox_sign">
                                    <div class="inline field">
                                        <div class="ui checkbox mncheck">
                                            <input type="checkbox" tabindex="0" class="hidden" id="showPassword" onchange="eyePassword()">
                                            <label class="text-muted">Tampilkan Kata Sandi</label>
                                        </div>
                                    </div>
                                </div>
                                {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
                            </div>                            
                        </div>
                    @else
                        <div class="col-md-4">
                            <div class="ui search focus">
                                <label class="form-label font-weight-bold">Kata Sandi <a href="javascript:void(0);" class="ml-2"  data-toggle="modal" data-target="#passwordInformation"><i class="fas fa-info-circle"></i></a></label>
                                <div class="ui left icon input swdh19">
                                    {{ html()->password('new_password')->attributes(['class' => $errors->has('new_password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kosongi jika tidak ganti kata sandi', 'autocomplete' => "off", 'id' => 'myPassword']) }}
                                </div>
                                <div class="ui form mt-2 checkbox_sign">
                                    <div class="inline field">
                                        <div class="ui checkbox mncheck">
                                            <input type="checkbox" tabindex="0" class="hidden" id="showPassword" onchange="eyePassword()">
                                            <label class="text-muted">Tampilkan Kata Sandi</label>
                                        </div>
                                    </div>
                                </div>
                                {!! $errors->first('new_password', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                    @endif
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Nama Lengkap <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nama Lengkap', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('name', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">NIK <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('nik', null)->attributes(['class' => $errors->has('nik') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nomor Induk Kependudukan (NIK)', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('nik', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Peran <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('role') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('role', $list['role'], null)->attributes(['class' => $errors->has('role') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose please..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Silahkan pilih</div>
                                <div class="menu" tabindex="-1">
                                    @foreach ($list['role'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('role', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Alamat Lengkap <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('address', null)->attributes(['class' => $errors->has('address') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Alamat Lengkap', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('address', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Tipe Pendaftaran <span class="text-danger">*</span></label>
                            <div class="ui search focus">
                                <div class="ui hj145 dropdown prompt srch_explore @error('type') is-invalid @enderror selection" style="width:100%">
                                    {{ html()->select('type', $list['type_regis'], null)->attributes(['class' => $errors->has('type') ? 'prompt srch_explore is-invalid' : '', 'id' => 'type'])->placeholder('- Pilih Jenis Pendaftaran-') }}
                                    <i class="dropdown icon"></i>
                                    <div class="default text">Pilih Jenis Pendaftaran</div>
                                    <div class="menu" tabindex="-1">
                                        @foreach ($list['type_regis'] as $item)
                                            <div class="item" data-value="{{$item}}">{{$item}}</div>
                                        @endforeach
                                    </div>
                                </div>
                                {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Nama Perusahaan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('company_name', null)->attributes(['class' => $errors->has('company_name') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nama Perusahaan', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('company_name', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Jabatan <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('position', null)->attributes(['class' => $errors->has('position') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Jabatan', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('position', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('management/user/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
                </div>
                {{ html()->closeModelForm() }}
            </div>
        </div>
    </div>            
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
                    Password minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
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

        function eyePassword() {
            var show = $('#showPassword').prop('checked');
            if (show) {
                document.getElementById('myPassword').type = "text";
            } else {
                document.getElementById('myPassword').type = "password";
            }
        }
    </script>
@endsection
