@extends('layouts.app')

@section('title', 'Ubah Nomor HP')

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
                        <a class="nav-link active" href="{{url('profile/change_phone')}}">Ubah Nomor HP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('profile/verify_email')}}">Verifikasi Email</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('profile/password')}}">Kata Sandi</a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="tab-content" style="min-height: 100vh;">
            <div class="top_countries">
                <div class="statement_content">
                    @if (session()->has('success'))
                        <div class="alert alert-success alert-dismissible fade show text-left" role="alert">
                            <h3 class="alert-heading mb-1">Sukses!</h3>
                            {!! session('success') !!}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if (session()->has('warning'))
                        <div class="alert alert-warning alert-dismissible fade show text-left" role="alert">
                            <h3 class="alert-heading mb-1">Peringatan!</h3>
                            {!! session('warning') !!}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if (session()->has('failed'))
                        <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
                            <h3 class="alert-heading mb-1">Gagal!</h3>
                            {!! session('failed') !!}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <h4 class="card-title mb-2">Ubah Nomor WhatsApp</h4>
                    <p class="text-muted">
                        Nomor HP hanya dapat diubah setelah Anda memasukkan kata sandi dan memverifikasi
                        kode OTP yang dikirim ke <b>nomor baru</b>. Nomor lama Anda akan diberi tahu setelah
                        perubahan berhasil.
                    </p>
                    <p class="mb-4">Nomor terdaftar saat ini : <b>{{ $user->phone_number }}</b>
                        @if ($user->phone_number_verified_at)
                            <span class="text-success fw-bold">(Terverifikasi)</span>
                        @else
                            <span class="text-warning fw-bold">(Belum Terverifikasi)</span>
                        @endif
                    </p>

                    @php($pendingPhoneNumber = session('change_phone_pending'))

                    @if (empty($pendingPhoneNumber))
                        {{ html()->form('POST', url('profile/change_phone/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                            <div class="row mb-4">
                                <label class="col-sm-3 col-form-label">Kata Sandi Anda <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="ui search focus">
                                        <div class="ui left icon input swdh19">
                                            {{ html()->password('password')->attributes(['class' => $errors->has('password') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kata Sandi Anda', 'id' => 'myPasswordOld']) }}
                                        </div>
                                        {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-4">
                                <label class="col-sm-3 col-form-label">Nomor WhatsApp Baru <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="ui search focus">
                                        <div class="ui left icon input swdh19">
                                            {{ html()->text('new_phone_number', old('new_phone_number'))->attributes(['class' => $errors->has('new_phone_number') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Contoh : 081234567890', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                                        </div>
                                        {!! $errors->first('new_phone_number', '<div class="invalid-feedback">:message</div>') !!}
                                    </div>
                                </div>
                            </div>
                            <div class="row justify-content-end">
                                <div class="col-sm-9">
                                    <div>
                                        <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-paper-plane"></i> Kirim Kode OTP ke Nomor Baru</button>
                                    </div>
                                </div>
                            </div>
                        {{ html()->closeModelForm() }}
                    @else
                        <div class="alert alert-info text-left" role="alert">
                            Kode OTP sudah dikirim ke nomor baru <b>{{ $pendingPhoneNumber }}</b>. Masukkan kode tersebut di bawah ini.
                        </div>
                        {{ html()->form('POST', url('profile/change_phone/verify'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                            <div class="row mb-4">
                                <label class="col-sm-3 col-form-label">Kode OTP <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="ui search focus">
                                        <div class="ui left icon input swdh19">
                                            {{ html()->text('otp', '')->attributes(['class' => 'prompt srch_explore', 'placeholder' => 'Masukkan kode OTP', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                                        </div>
                                        {!! $errors->first('otp', '<div class="invalid-feedback">:message</div>') !!}
                                    </div>
                                </div>
                            </div>
                            <div class="row justify-content-end">
                                <div class="col-sm-9">
                                    <div>
                                        <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Simpan Nomor Baru</button>
                                    </div>
                                </div>
                            </div>
                        {{ html()->closeModelForm() }}
                    @endif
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
