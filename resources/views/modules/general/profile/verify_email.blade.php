@extends('layouts.app')

@section('title', 'Verifikasi Email')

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
                        <a class="nav-link" href="{{url('profile/change_phone')}}">Ubah Nomor HP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="{{url('profile/verify_email')}}">Verifikasi Email</a>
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
                    @if (session()->has('failed'))
                        <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
                            <h3 class="alert-heading mb-1">Gagal!</h3>
                            {!! session('failed') !!}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <h4 class="card-title mb-2">Verifikasi Email</h4>
                    <p class="mb-4">Email terdaftar : <b>{{ $user->email }}</b>
                        @if ($user->email_verified_at)
                            <span class="text-success fw-bold">(Terverifikasi)</span>
                        @else
                            <span class="text-warning fw-bold">(Belum Terverifikasi)</span>
                        @endif
                    </p>

                    @if ($user->email_verified_at)
                        <div class="alert alert-success text-left" role="alert">
                            Email Anda sudah terverifikasi. Tidak ada langkah tambahan yang diperlukan.
                        </div>
                    @else
                        <p class="text-muted">
                            Kami akan mengirim kode verifikasi (OTP) ke alamat email di atas.
                            Kode berlaku beberapa menit dan hanya bisa dipakai satu kali.
                        </p>
                        {{ html()->form('POST', url('profile/verify_email/send_otp'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                            <div class="row justify-content-end">
                                <div class="col-sm-9">
                                    <div>
                                        <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-paper-plane"></i> Kirim Kode Verifikasi</button>
                                    </div>
                                </div>
                            </div>
                        {{ html()->closeModelForm() }}

                        <hr class="my-4">

                        {{ html()->form('POST', url('profile/verify_email/verify'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                            <div class="row mb-4">
                                <label class="col-sm-3 col-form-label">Kode OTP <span class="text-danger">*</span></label>
                                <div class="col-sm-9">
                                    <div class="ui search focus">
                                        <div class="ui left icon input swdh19">
                                            {{ html()->text('otp', '')->attributes(['class' => 'prompt srch_explore', 'placeholder' => 'Masukkan kode verifikasi dari email', 'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)']) }}
                                        </div>
                                        {!! $errors->first('otp', '<div class="invalid-feedback">:message</div>') !!}
                                    </div>
                                </div>
                            </div>
                            <div class="row justify-content-end">
                                <div class="col-sm-9">
                                    <div>
                                        <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i class="fa fa-save"></i> Verifikasi Email</button>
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
