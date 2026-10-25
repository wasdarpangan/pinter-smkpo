@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <h2 class="setting-title"><i class="uil uil-cog"></i> Pengaturan</h2>
        <div class="top_countries mb-2">
            <div class="setting_tabs">
                <ul class="nav nav-pills mb-2 mt-2 ml-2" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('profile/edit')}}">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="{{url('profile/password')}}">Kata Sandi</a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="tab-content" style="min-height: 100vh;">
            <div class="top_countries">
                <div class="statement_content">
                    <h4 class="card-title mb-4">Perbarui Kata Sandi Anda</h4>
                    {{ html()->form('POST', url('profile/update_password'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Kata Sandi Lama <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kata Sandi Lama', 'id' => 'myPasswordOld']) }}
                                    </div>
                                    {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                                <div class="ui form mt-2 checkbox_sign">
                                    <div class="inline field">
                                        <div class="ui checkbox mncheck">
                                            <input type="checkbox" tabindex="0" class="hidden" id="showPasswordOld" onchange="eyePasswordOld()">
                                            <label class="text-muted">Tampilkan Kata Sandi Lama</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Kata Sandi Baru <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {{ html()->password('new_password')->attributes(['class' => $errors->has('new_password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kata Sandi baru minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!', 'id' => 'myPasswordNew']) }}
                                    </div>
                                    {!! $errors->first('new_password', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                                <div class="ui form mt-2 checkbox_sign">
                                    <div class="inline field">
                                        <div class="ui checkbox mncheck">
                                            <input type="checkbox" tabindex="0" class="hidden" id="showPasswordNew" onchange="eyePasswordNew()">
                                            <label class="text-muted">Tampilkan Kata Sandi Baru</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {{ html()->password('new_password_confirmation')->attributes(['class' => $errors->has('new_password_confirmation') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Ulangi Kata Sandi Baru', 'id' => 'myPasswordConfirm']) }}
                                    </div>
                                    {!! $errors->first('new_password_confirmation', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                                <div class="ui form mt-2 checkbox_sign">
                                    <div class="inline field">
                                        <div class="ui checkbox mncheck">
                                            <input type="checkbox" tabindex="0" class="hidden" id="showPasswordConfirm" onchange="eyePasswordConfirm()">
                                            <label class="text-muted">Tampilkan Konfirmasi Kata Sandi Baru</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row justify-content-end">
                            <div class="col-sm-9">
                                <div>
                                    <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Perbarui Kata Sandi</button>
                                </div>
                            </div>
                        </div>
                    {{ html()->closeModelForm() }}
                </div>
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
        function eyePasswordOld() {
            var show = $('#showPasswordOld').prop('checked');
            if (show) {
                document.getElementById('myPasswordOld').type = "text";
            } else {
                document.getElementById('myPasswordOld').type = "password";
            }
        }

        function eyePasswordNew() {
            var show = $('#showPasswordNew').prop('checked');
            if (show) {
                document.getElementById('myPasswordNew').type = "text";
            } else {
                document.getElementById('myPasswordNew').type = "password";
            }
        }

        function eyePasswordConfirm() {
            var show = $('#showPasswordConfirm').prop('checked');
            if (show) {
                document.getElementById('myPasswordConfirm').type = "text";
            } else {
                document.getElementById('myPasswordConfirm').type = "password";
            }
        }
    </script>
@endsection
