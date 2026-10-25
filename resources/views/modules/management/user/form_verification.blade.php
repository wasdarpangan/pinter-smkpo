@extends('layouts.app')

@section('title', 'Form Verifikasi')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-users-alt"></i> Form Verifikasi</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form Verifikasi Pengguna Aplikasi {{ config('app.name') }}</h2>
            </div>
            <div class="statement_content">
                {{ html()->form('POST', url('management/user/verification'))->attributes(['id' => 'my-form'])->open() }}
                {{ html()->hidden('id', $user->id) }}
                <div class="row mb-3">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Email</span>
                        <p>{{ $user->email }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Nama Pengguna</span>
                        <p>{{ $user->name }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">NIK</span>
                        <p>{{ $user->nik }}</p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <span class="font-weight-bold">No WA</span>
                        <p>{{ $user->phone_number }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Alamat</span>
                        <p>{{ $user->address }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Perusahaan</span>
                        <p>{{ $user->company_name }}</p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Peran</span>
                        <p>{{ $user->role }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Status</span>
                        <p>{{ $user->status }}</p>
                    </div>
                    <div class="col-md-4">
                        <span class="font-weight-bold">Waktu Registrasi</span>
                        <p>{{ $user->created_at ? IndonesianDateTime($user->created_at).' WIB' : '-' }}</p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <span class="font-weight-bold">Dokumen Surat Penugasan</span>
                        <p>
                            @if ($user->file_letter_assignment)
                                <a href="{{ url('storage/'.$user->file_letter_assignment) }}" class="btn btn-sm btn-success mt-2" target="_blank">Lihat Dokumen</a>
                            @else
                                <span class="badge badge-danger mt-2">Tidak ada dokumen</span>
                            @endif
                        </p>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Hasil Verifikasi <span class="text-danger">*</span></label>
                        {{ html()->select('status', ['Ditolak' => 'Ditolak', 'Diterima' => 'Diterima'], null)->attributes(['class' => 'form-control', 'required'])->placeholder('Choose please..') }}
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
    </script>
@endsection
