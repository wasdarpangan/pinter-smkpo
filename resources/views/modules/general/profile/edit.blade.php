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
                        <a class="nav-link active" href="{{url('profile/edit')}}">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('profile/password')}}">Kata Sandi</a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="tab-content" style="min-height: 100vh;">
            <div class="row">
                <div class="col-xl-4">
                    <div class="top_countries">
                        <div class="statement_content">
                            <h4 class="card-title mb-4">Informasi Pribadi</h4>
                            <div class="table-responsive">
                                <table class="table ucp-table table-striped">
                                    <tbody>
                                        <tbody>
                                            <tr>
                                                <th scope="row">NIK :</th>
                                                <td>{{ $user->nik }}</td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Email :</th>
                                                <td>
                                                    @if ($user->email)
                                                        {{ $user->email }}<br>
                                                        @if ($user->email_verified_at)
                                                            <span class="text-success fw-bold">(Terverifikasi)</span>
                                                        @else
                                                            <span class="text-warning fw-bold">(Belum Terverifikasi)</span>
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>                                        
                                            <tr>
                                                <th scope="row">Nama Lengkap :</th>
                                                <td>{{ $user->name }}</td>
                                            </tr>    
                                            <tr>
                                                <th scope="row">No. Whatsapp :</th>
                                                <td>
                                                    {{ $user->phone_number }}
                                                    @if ($user->phone_number_verified_at)
                                                        <span class="text-success fw-bold">(Terverifikasi)</span>
                                                    @else
                                                        <span class="text-warning fw-bold">(Belum Terverifikasi)</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th scope="row">Alamat :</th>
                                                <td>{{ $user->address }}</td>
                                            </tr>       
                                            <tr>
                                                <th scope="row">Perusahaan :</th>
                                                <td>{{$user->company_name}}</td>
                                            </tr>    
                                            <tr>
                                                <th scope="row">Jabatan :</th>
                                                <td>{{$user->position}}</td>
                                            </tr>                             
                                        </tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-8">
                    <div class="top_countries">
                        <div class="statement_content">
                            <h4 class="card-title mb-4">Perbarui Profil Anda</h4>
                            {{ html()->modelForm($user, 'POST', url('profile/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->acceptsFiles()->open() }}                                
                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">NIK <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('nik', null)->attributes(['class' => $errors->has('nik') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'NIK', 'onkeypress' => "return (event.charCode >= 48 && event.charCode <= 57)"]) }}
                                            </div>
                                            {!! $errors->first('nik', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Email <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('email', null)->attributes(['class' => $errors->has('email') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Contoh : smkpo@pom.go.id']) }}
                                            </div>
                                            {!! $errors->first('email', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('name', null)->attributes(['class' => $errors->has('name') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Contoh : Katelin Gerlach, S.E.']) }}
                                            </div>
                                            {!! $errors->first('name', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">No Whatsapp <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('phone_number', null)->attributes(['class' => $errors->has('phone_number') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nomor Whatsapp', 'onkeypress' => "return (event.charCode >= 48 && event.charCode <= 57)", 'readonly' => 'readonly']) }}
                                            </div>
                                            {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                        <small class="text-muted">Ingin mengganti nomor? Gunakan halaman <a href="{{ url('profile/change_phone') }}">Ubah Nomor HP</a> (perlu verifikasi OTP ke nomor baru).</small>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Alamat <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('address', null)->attributes(['class' => $errors->has('address') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Alamat']) }}
                                            </div>
                                            {!! $errors->first('address', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('company_name', null)->attributes(['class' => $errors->has('company_name') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Nama Perusahaan']) }}
                                            </div>
                                            {!! $errors->first('company_name', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Jabatan <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->text('position', null)->attributes(['class' => $errors->has('position') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Jabatan']) }}
                                            </div>
                                            {!! $errors->first('position', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label class="col-sm-3 col-form-label">Foto Profil</label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->file('profile_photo_path')->attributes(array_merge(['class' => $errors->has('profile_photo_path') ? 'form-control is-invalid' : 'form-control'], uploadPolicy()->attributes('profile_photo'))) }}
                                            </div>
                                            @include('partials.upload-hint', ['point' => 'profile_photo'])
                                            {!! $errors->first('profile_photo_path', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>
                                <div class="row justify-content-end">
                                    <div class="col-sm-9">
                                        <div>
                                            <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Perbarui Profil</button>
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
    <script type="text/javascript">
        
    </script>
@endsection
