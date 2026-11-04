@extends('layouts.app')

@section('title', 'Setting Aplikasi')

@section('content')
<div class="row">
    <div class="col-lg-12">	
        <h2 class="st_title"><i class="uil uil-cog"></i> Pengaturan Aplikasi</h2>
    </div>					
</div>
<div class="row">
    <div class="col-lg-12">	
        <div class="top_countries mb-2">
            <div class="setting_tabs">
                <ul class="nav nav-pills mb-2 mt-2 ml-2" id="pills-tab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="">Umum</a>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="tab-content" style="min-height: 100vh;">
            <div class="row">
                @include('layouts.notification')
                <div class="col-xl-12">
                    <div class="top_countries">
                        <div class="statement_content">
                            {{ html()->modelForm($data, 'POST', url('setting/app/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->acceptsFiles()->open() }}                                
                            {{ html()->hidden('id', $data->id) }}
                                @if (!empty($plaintextColumns))
                                <div class="row mb-4">
                                    <div class="col-sm-12">
                                        <div class="alert alert-warning mb-0">
                                            Kredensial masih tersimpan sebagai plaintext ({{ implode(', ', $plaintextColumns) }}). Jalankan migration atau simpan ulang isian tersebut di halaman ini agar tersimpan terenkripsi.
                                        </div>
                                    </div>
                                </div>
                                @endif
                                <div class="row mb-4">
                                    <div class="col-sm-12">
                                        <div class="alert alert-info mb-0">
                                            @if ($mailSource === \App\Services\Settings\AppCredentials::SOURCE_ENV)
                                                SMTP yang dipakai: <b>environment</b> (<code>MAIL_HOST</code> terisi). Isian Host/User/Password/Port Mail di bawah tidak dipakai selama <code>MAIL_HOST</code> terisi.
                                            @elseif ($mailSource === \App\Services\Settings\AppCredentials::SOURCE_DATABASE)
                                                SMTP yang dipakai: <b>isian di halaman ini</b> (<code>MAIL_HOST</code> kosong).
                                            @else
                                                SMTP belum dikonfigurasi: <code>MAIL_HOST</code> kosong dan Host Mail di bawah belum diisi.
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Nama Aplikasi <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nama Aplikasi']) }}
                                            </div>
                                            {!! $errors->first('name', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Host Mail <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('host_mail', null)->attributes(['class' => $errors->has('host_mail') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Host Mail']) }}
                                            </div>
                                            {!! $errors->first('host_mail', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">User Mail <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('user_mail', null)->attributes(['class' => $errors->has('user_mail') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'User Mail']) }}
                                            </div>
                                            {!! $errors->first('user_mail', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Password Mail <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->password('password_mail')->attributes(['class' => $errors->has('password_mail') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => !empty($data->password_mail) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Password Mail', 'autocomplete' => 'new-password']) }}
                                            </div>
                                            {!! $errors->first('password_mail', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Port Mail <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('port_mail', null)->attributes(['class' => $errors->has('port_mail') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Port Mail', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                                            </div>
                                            {!! $errors->first('port_mail', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Logo</label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->file('logo')->attributes(array_merge(['class' => $errors->has('logo') ? 'form-control is-invalid' : 'form-control'], uploadPolicy()->attributes('app_logo'))) }}
                                            </div>
                                            @include('partials.upload-hint', ['point' => 'app_logo'])
                                            @if ($data->logo)
                                            <br>
                                            <small class="text-primary"><a href="{{ url('storage/'.$data->logo) }}" target="_blank"><i class="fa fa-link"></i> File</a></small>
                                            @endif
                                            {!! $errors->first('logo', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Manual Book</label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->file('manual_book')->attributes(array_merge(['class' => $errors->has('manual_book') ? 'form-control is-invalid' : 'form-control'], uploadPolicy()->attributes('manual_book'))) }}
                                            </div>
                                            @include('partials.upload-hint', ['point' => 'manual_book'])
                                            @if ($data->manual_book)
                                            <br>
                                            <small class="text-primary"><a href="{{ url('storage/'.$data->manual_book) }}" target="_blank"><i class="fa fa-link"></i> File</a></small>
                                            @endif
                                            {!! $errors->first('manual_book', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row justify-content-end">
                                    <div class="col-sm-9">
                                        <div>
                                            <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Update</button>
                                        </div>
                                    </div>
                                </div>
                            {{ html()->closeModelForm() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection