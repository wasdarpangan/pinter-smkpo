@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <h2 class="setting-title"><i class="uil uil-cog"></i> Setting</h2>
        <div class="top_countries mb-2">
            <div class="setting_tabs">
                <ul class="nav nav-pills mb-2 mt-2 ml-2" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('profile/edit')}}">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="{{url('profile/password')}}">Password</a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="tab-content" style="min-height: 100vh;">
            <div class="top_countries">
                <div class="statement_content">
                    <h4 class="card-title mb-4">Update your password</h4>
                    {!! Form::open(['url' => 'profile/update_password', 'method' => 'post', 'autocomplete' => 'off', 'id' => 'my-form']) !!}
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Password Lama <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {!! Form::password('password', ['class' => $errors->has('password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Password Lama']) !!}
                                    </div>
                                    {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Password Baru <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {!! Form::password('new_password', ['class' => $errors->has('new_password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Password baru minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!']) !!}
                                    </div>
                                    {!! $errors->first('new_password', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <label class="col-sm-3 col-form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <div class="col-sm-9">
                                <div class="ui search focus">
                                    <div class="ui left icon input swdh19">
                                        {!! Form::password('new_password_confirmation', ['class' => $errors->has('new_password_confirmation') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Ulangi Password Baru']) !!}
                                    </div>
                                    {!! $errors->first('new_password_confirmation', '<div class="invalid-feedback">:message</div>') !!}
                                </div>
                            </div>
                        </div>
                        <div class="row justify-content-end">
                            <div class="col-sm-9">
                                <div>
                                    <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Update Password</button>
                                </div>
                            </div>
                        </div>
                    {!! Form::close() !!}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    <script type="text/javascript">
        
    </script>
@endsection
