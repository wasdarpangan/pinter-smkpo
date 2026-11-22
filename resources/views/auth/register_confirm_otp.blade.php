@extends('layouts.auth')

@section('title', 'Verifikasi Akun')
@section('auth_split', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Verifikasi akun</h1>
    <p class="thm-auth__lead">Masukkan kode OTP yang kami kirim ke nomor WhatsApp Anda.</p>
</div>

@include('auth.partials.alerts')

{{ html()->form('POST', url('register/verification'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
    <div class="thm-field">
        <label class="thm-field__label" for="phone_number">Nomor WhatsApp</label>
        <input type="text" class="form-control @error('phone_number') is-invalid @enderror" name="phone_number" id="phone_number" value="{{ old('phone_number', $user->phone_number) }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" disabled>
        <small class="thm-field__hint">Nomor anda sudah tidak aktif? <a href="{{url('register/change_number')}}" class="thm-auth__link">Edit Nomor</a></small>
        @error('phone_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        <label class="thm-field__label" for="otp">Kode OTP <span class="thm-field__req">*</span></label>
        <input type="text" class="form-control @error('otp') is-invalid @enderror" name="otp" id="otp" placeholder="Masukkan kode OTP Anda" value="" inputmode="numeric" autocomplete="one-time-code" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
        @error('otp')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Verifikasi Akun</button>
{{ html()->closeModelForm() }}

<hr class="thm-auth__divider">
{{ html()->form('POST', url('register/resend_otp'))->attributes(['autocomplete' => 'off'])->open() }}
    <span class="thm-auth__timer" id="timer" aria-live="polite"></span>
    <button class="btn btn-outline-secondary btn-block" type="submit" id="btn-resend-otp" disabled>Kirim Kode OTP Ulang</button>
    <a href="javascript:void(0);" onclick="delete_user()" class="btn btn-outline-danger btn-block">Hapus Akun</a>
{{ html()->closeModelForm() }}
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
            document.getElementById('timer').innerHTML = 'Kirim ulang kode tersedia dalam ' + m + ':' + s;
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
            document.getElementById('timer').innerHTML = '';
            element.classList.remove("btn-outline-secondary");
            element.classList.add("btn-success");
        }

        timer({{ $remainingTime }});

        function delete_user() {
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
                        type: 'post',
                        data: {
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
    </script>
@endsection