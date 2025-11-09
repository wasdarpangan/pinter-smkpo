@extends('layouts.auth')

@section('title', 'Verifikasi Akun')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Verifikasi Akun</h2>
        <p>{{ config('app.name') }}</p>
        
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

        {!! Form::open(['url' => 'register/verification', 'method' => 'post', 'autocomplete' => 'off', 'id' => 'my-form']) !!}
        {!! Form::hidden('id', $user->id) !!}
            <div class="mb-3">
                <label class="form-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" placeholder="Masukkan email atau nomor whatsapp Anda" value="{{ old('phone_number', $user->phone_number) }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" disabled>
                <small class="text-muted">Nomor anda sudah tidak aktif ? Perbarui nomor whatsapp anda melalui link : <a href="{{url('register/change_number?id='.$user->id)}}">Edit Nomor</a></small>
                {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                <label class="form-label">Kode OTP <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" placeholder="Masukkan kode OTP Anda" value="{{ old('otp') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
                {!! $errors->first('otp', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="mb-3">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="mb-3">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Verifikasi Akun</button>                
            </div>
        {!! Form::close() !!}

        {!! Form::open(['url' => 'register/resend_otp', 'method' => 'post', 'autocomplete' => 'off', 'id' => 'my-form']) !!}
        {!! Form::hidden('id', $user->id) !!}
            <hr class="my-4">
            <div class="mb-3">
                <span class="text-muted" id="timer"></span>
                <button class="btn btn-outline-secondary btn-block mt-2 login-btn" type="submit" id="btn-resend-otp" disabled>Kirim Kode OTP Ulang</button>
                <a href="javascript:void(0);" onclick="delete_user('{{$user->id}}')" class="btn btn-warning btn-block login-btn">Hapus Akun</a>
            </div>
        {!! Form::close() !!}
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    <script type="text/javascript">
        let timerOn = true;

        function timer(remaining) {
            var m = Math.floor(remaining / 60);
            var s = remaining % 60;

            m = m < 10 ? '0' + m : m;
            s = s < 10 ? '0' + s : s;
            document.getElementById('timer').innerHTML = 'Time Remaining: ' + m + ':' + s;
            remaining -= 1;

            if (remaining >= 0 && timerOn) {
                setTimeout(function() {
                    timer(remaining);
                }, 1000);
                return;
            }

            if (!timerOn) {
                // Do validate stuff here
                return;
            }

            // Do timeout stuff here
            var element = document.getElementById("btn-resend-otp");
            element.disabled = false;
            element.classList.remove("btn-outline-secondary");
            element.classList.add("btn-success");
        }

        timer({{ $remainingTime }});

        function delete_user(uuid) {
            if (uuid == '') {
                swal({
                    title: "Failed!",
                    text: "<b>Parameter tidak boleh kosong!</b>",
                    type: "error",
                    html: true
                });
            } else {
                swal({
                    title: "Apakah anda yakin?",
                    text: 'Akan menghapus akun ini ?',
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#2196F3",
                    confirmButtonText: "Yes",
                    cancelButtonText: "No",
                    closeOnConfirm: false,
                    closeOnCancel: false,
                    html: true,
                    showLoaderOnConfirm: true
                }, function (isConfirm) {
                    if (isConfirm) {
                        $.ajax({
                            url: '{{ url('register/delete') }}',
                            type: 'get',
                            data: {
                                id : uuid,
                                "_token": "{{ csrf_token() }}",
                            },
                            success: function(data) {
                                swal({
                                    title: "Success!",
                                    text: 'Data akun berhasil dihapus!',
                                    type: "success",
                                    html: true,
                                }, function(){
                                    var url = '{{ url('/register') }}';
                                    location.href = url;
                                });
                            },
                            error:function (exception) {
                                swal("Gagal", " Gagal memproses, "+exception.statusText+" !", "error");
                            }
                        });
                    } else {
                        swal({
                            title: "Cancel!",
                            text: "Proses dibatalkan !",
                            type: "error",
                            timer: 2500
                        });
                    }
                });
            }
        }
    </script>
@endsection