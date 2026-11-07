@extends('layouts.auth')

@section('title', 'Register')

@section('content')
<div class="col-lg-6 col-md-8">
    <div class="sign_form" style="text-align: left;">
        <h2>Selamat Datang di {{ config('app.name') }}</h2>
        <p>Daftar dan Mulai Belajar!</p>
        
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

        @if (session()->has('warning'))
            <div class="alert alert-warning alert-dismissible fade show text-left" role="alert">
                <h3 class="alert-heading mb-1">Perhatian!</h3>
                {!! session('warning') !!}
                <br><a href="{{ url('login') }}" class="alert-link">Masuk ke halaman Login</a>
                &middot; <a href="{{ url('password/reset') }}" class="alert-link">Lupa Password</a>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {{ html()->form('POST', url('register'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->acceptsFiles()->open() }}
            <div class="ui search focus mt-15">
                <div class="ui hj145 dropdown prompt srch_explore @error('type') is-invalid @enderror selection" style="width:100%">
                    {{ html()->select('type', $data['type_regis'], null)->attributes(['class' => $errors->has('type') ? 'prompt srch_explore is-invalid' : '', 'id' => 'type'])->placeholder('- Pilih Jenis Pendaftaran-') }}
                    <i class="dropdown icon"></i>
                    <div class="default text">Pilih Jenis Pendaftaran</div>
                    <div class="menu" tabindex="-1">
                        @foreach ($data['type_regis'] as $item)
                            <div class="item" data-value="{{$item}}">{{$item}}</div>
                        @endforeach
                    </div>
                </div>
                {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15" id="regis_type_detail" style="display: none;">
                <div class="ui hj145 dropdown prompt srch_explore @error('type_detail') is-invalid @enderror selection" style="width:100%">
                    {{ html()->select('type_detail', $data['type_regis_detail'], null)->attributes(['class' => $errors->has('type_detail') ? 'prompt srch_explore is-invalid' : '', 'id' => 'type_detail'])->placeholder('- Pilih Jenis Pelaku Usaha-') }}
                    <i class="dropdown icon"></i>
                    <div class="default text">Pilih Jenis Pelaku Usaha</div>
                    <div class="menu" tabindex="-1">
                        @foreach ($data['type_regis_detail'] as $item)
                            <div class="item" data-value="{{$item}}">{{$item}}</div>
                        @endforeach
                    </div>
                </div>
                {!! $errors->first('type', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15" id="nip_pegawas" style="display: none;">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('nip') is-invalid @enderror" maxlength="18" type="text" name="nip" id="nip" placeholder="Masukan NIP Pengawas" 
                        {{-- @if(ENV('APP_ENV') == 'local')
                            value="123456789012345678"
                        @else --}}
                            value="{{ old('nip') }}"
                        {{-- @endif --}}
                        onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">															
                    <div class="form-control-counter" id="btn-cek-siasn" data-purpose="form-control-counter" onclick="check_siasn();">
                        <span class="fa fa-search"></span> SIASN
                    </div>
                    <i class="uil uil-user icon icon2"></i>                    
                </div>
                {!! $errors->first('nip', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('name') is-invalid @enderror" type="text" name="name" placeholder="Nama Lengkap" 
                    {{-- @if(ENV('APP_ENV') == 'local')
                        value="Zoel"
                    @else --}}
                        value="{{ old('name') }}"
                    {{-- @endif --}}
                    >															
                    <i class="uil uil-user icon icon2"></i>                    
                </div>
                {!! $errors->first('name', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('nik') is-invalid @enderror" type="text" maxlength="18" name="nik" placeholder="Nomor Induk Kependudukan (NIK)" 
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="9876543210987654" --}}
                    {{-- @else --}}
                        value="{{ old('nik') }}"
                    {{-- @endif --}}
                    onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">															
                    <i class="uil uil-file icon icon2"></i>                    
                </div>
                {!! $errors->first('nik', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('address') is-invalid @enderror" type="text" name="address" placeholder="Alamat Lengkap" 
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="Dummy Address, 123 Main St" --}}
                    {{-- @else --}}
                        value="{{ old('address') }}"
                    {{-- @endif --}}
                    >															
                    <i class="uil uil-location-pin-alt icon icon2"></i>                    
                </div>
                {!! $errors->first('address', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('email') is-invalid @enderror" type="email" name="email" placeholder="Email Yang Masih Aktif" 
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="katsurito12@gmail.com" --}}
                    {{-- @else --}}
                        value="{{ old('email') }}"
                    {{-- @endif --}}
                    >															
                    <i class="uil uil-fast-mail-alt icon icon2"></i>                    
                </div>
                {!! $errors->first('email', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('phone_number') is-invalid @enderror" maxlength="15" type="text" name="phone_number" id="phone_number" placeholder="Nomor WhatsApp Yang Masih Aktif" 
                    {{-- @if(ENV('APP_ENV') == 'local')
                        value="081937405027"
                    @else --}}
                        value="{{ old('phone_number') }}"
                    {{-- @endif --}}
                    onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">															
                    <div class="form-control-counter" id="btn-cek-wa" data-purpose="form-control-counter" onclick="check_contact();">
                        <span class="fa fa-search"></span> Cek Nomor
                    </div>
                    <i class="uil uil-whatsapp icon icon2"></i>                    
                </div>
                <small class="text-muted">Nomor ini akan digunakan sebagai media notifikasi!</small>
                {!! $errors->first('phone_number', '<div class="invalid-feedback">:message</div>') !!}
            </div>        
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('company_name') is-invalid @enderror" type="text" name="company_name" placeholder="Nama Perusahaan Anda" 
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="Dummy Company Inc." --}}
                    {{-- @else --}}
                        value="{{ old('company_name') }}"
                    {{-- @endif --}}
                    >															
                    <i class="uil uil-building icon icon2"></i>                    
                </div>
                {!! $errors->first('company_name', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('position') is-invalid @enderror" type="text" name="position" placeholder="Jabatan Anda" 
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="Dummy Position" --}}
                    {{-- @else --}}
                        value="{{ old('position') }}"
                    {{-- @endif --}}
                    maxlength="350">															
                    <i class="uil uil-user-times icon icon2"></i>                    
                </div>
                {!! $errors->first('position', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input type="file" title="Surat Penugasan" class="prompt srch_explore @error('file_letter_assignment') is-invalid @enderror" name="file_letter_assignment" {!! uploadPolicy()->attributesHtml('register_letter') !!}>
                    <i class="uil uil-link-h icon icon2"></i>                    
                </div>
                <small class="text-muted">Upload <b>Surat Penugasan</b>. {{ uploadPolicy()->hint('register_letter') }}</small>
                {!! $errors->first('file_letter_assignment', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('password') is-invalid @enderror" type="password" name="password" placeholder="Kata Sandi" id="myPassword"
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="Password8!@" --}}
                    {{-- @endif --}}
                    >
                    <i class="uil uil-key-skeleton-alt icon icon2"></i>
                </div>
                <small class="text-muted">Kata Sandi minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial!</small>
                {!! $errors->first('password', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui form mt-2 checkbox_sign">
                <div class="inline field">
                    <div class="ui checkbox mncheck">
                        <input type="checkbox" tabindex="0" class="hidden" id="showPassword" onchange="eyePassword()">
                        <label class="text-muted">Tampilkan Kata Sandi</label>
                    </div>
                </div>
            </div>
            <div class="ui search focus mt-15">
                <div class="ui left icon input swdh95">
                    <input class="prompt srch_explore @error('password_confirmation') is-invalid @enderror" type="password" name="password_confirmation" placeholder="Konfirmasi Kata Sandi (Ketik Ulang Kata Sandi)" id="myPasswordConfirm"
                    {{-- @if(ENV('APP_ENV') == 'local') --}}
                        {{-- value="Password8!@" --}}
                    {{-- @endif --}}
                    >
                    <i class="uil uil-key-skeleton-alt icon icon2"></i>
                </div>
                {!! $errors->first('password_confirmation', '<div class="invalid-feedback">:message</div>') !!}
            </div>
            <div class="ui form mt-2 checkbox_sign">
                <div class="inline field">
                    <div class="ui checkbox mncheck">
                        <input type="checkbox" tabindex="0" class="hidden" id="showPasswordConfirm" onchange="eyePasswordConfirm()">
                        <label class="text-muted">Tampilkan Konfirmasi Kata Sandi</label>
                    </div>
                </div>
            </div>
            <div class="mt-15 text-left">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input @error('terms') is-invalid @enderror" name="terms" value="1" id="terms" required {{ old('terms') ? 'checked' : '' }}>
                    <label class="custom-control-label text-muted" for="terms">
                        Saya telah membaca dan menyetujui
                        <a href="{{ url('syarat-ketentuan') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
                        serta
                        <a href="{{ url('kebijakan-privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>
                        {{ config('app.name') }}, termasuk pemrosesan data pribadi saya sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.
                    </label>
                </div>
                @error('terms')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="ui search focus mt-15">
                {!! Captcha::display() !!}
                @error('g-recaptcha-response')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
            </div>
            <div class="ui search focus mt-15">
                <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Kirim</button>
            </div>
        {{ html()->closeModelForm() }}
        <p class="mb-0 mt-30">Sudah memiliki akun? <a href="{{ url('login') }}">Masuk</a></p>
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
<input type="hidden" id="isNotProduction" value="{{$data['is_not_production']}}">
@endsection

@section('js')
<script type="text/javascript">
var siasnVerified = false;

function updateSubmitState() {
    var type = $('#type').val();
    var mustVerifySiasn = type === 'Pengawas';
    var disabled = mustVerifySiasn && !siasnVerified;

    $('#btn-submit').prop('disabled', disabled);
    $('#btn-submit').attr('title', disabled ? 'Untuk Pengawas, verifikasi SIASN wajib dilakukan terlebih dahulu.' : '');
}

function setPengawasReadonlyState(isReadonly) {
    var readonlyFields = [
        "input[name='name']",
        "input[name='position']",
        "input[name='email']",
        "input[name='company_name']"
    ];

    readonlyFields.forEach(function(selector) {
        $(selector).prop('readonly', isReadonly);
    });

    $('#nip').prop('readonly', isReadonly);
}

function resetSiasnVerification() {
    siasnVerified = false;
    setPengawasReadonlyState(false);
    updateSubmitState();
}

// Error text for the "Check" buttons; HTTP 429 means the per-minute limit was reached.
function lookupErrorMessage(exception) {
    if (exception.status === 429) {
        return "Terlalu banyak percobaan. Silakan coba lagi dalam 1 menit.";
    }
    return "Gagal memproses, " + exception.statusText + " !!";
}

function check_wa(number) {
    // var number = $('#phone_number').val(); // This line is no longer needed as number is passed as a parameter
    if (number.length <10) {
        swal({
            title: "Failed!",
            text: "<b>Nomer Whatsapp minimal 10 karakter</b>",
            type: "error",
            html: true
        });
    } else {
        $('#btn-cek-wa').html('Loading...');
        $.ajax({
            url: '{{ url('get/whatsapp') }}',
            type: 'post',
            data: {
                number: number,
                "_token": "{{ csrf_token() }}",
            },
            success: function(data) {
                console.log(data);
                if (data.status == 'OK') {
                    swal({
                        title: "Informasi!",
                        text: "<b>Nomor Whatsapp : "+data.phone+"</b><br><b>Status WA : "+data.status_wa+"</b>",
                        type: "warning",
                        html: true
                    });
                } else {
                    swal("Gagal", data.message+" !!", "error");
                }
                $('#btn-cek-wa').html('<span class="fa fa-search"></span> Check Nomor');
            },
            error:function (exception) {
                swal("Gagal", lookupErrorMessage(exception), "error");
                $('#btn-cek-wa').html('<span class="fa fa-search"></span> Check Nomor');
            }
        });
    }
}

function check_telegram(number) {
    $('#btn-cek-wa').html('Loading...');

    $.ajax({
        url: '{{ url('get/telegram') }}',
        type: 'post',
        data: {
            number: number,
            "_token": "{{ csrf_token() }}",
        },
        success: function(data) {
            console.log(data);
            if (data.status == 'OK') {
                swal({
                    title: "Telegram Valid!",
                    text: "<b>Bot Telegram : "+data.title+"</b>",
                    type: "success",
                    html: true
                });
            } else {
                swal("Gagal", data.message+" !!", "error");
            }
            $('#btn-cek-wa').html('<span class="fa fa-search"></span> Check Nomor');
        },
        error:function (exception) {
            swal("Gagal", lookupErrorMessage(exception), "error");
        }
    });
}

function check_siasn() {
    var number = $('#nip').val();
    if (number.length <18) {
        resetSiasnVerification();
        swal({
            title: "Failed!",
            text: "<b>NIP minimal 18 karakter</b>",
            type: "error",
            html: true
        });
    } else {
        $('#btn-cek-siasn').html('Loading...'); 
        $('#btn-cek-siasn').prop('disabled', true);
        $.ajax({
            url: '{{ url('get/employee') }}',
            type: 'post',
            data: {
                nip: number,
                "_token": "{{ csrf_token() }}",
            },
            success: function(data) {
                if (data.status == 'OK') {
                    $("input[name*='name']").val(data.name);
                    $("input[name*='position']").val(data.position);
                    $("input[name*='email']").val(data.email);
                    $("input[name*='phone_number']").val(data.phone);
                    $("input[name*='nik']").val(data.nik);
                    $("input[name*='company_name']").val(data.work_unit_name);
                    siasnVerified = true;
                    setPengawasReadonlyState(true);
                    updateSubmitState();
                    swal("Sukses", "Data SIASN berhasil diverifikasi dan field sensitif dikunci.", "success");
                } else {
                    resetSiasnVerification();
                    swal("Gagal", data.message+" !!", "error");
                }
                $('#btn-cek-siasn').html('<span class="fa fa-search"></span> Search');
                $('#btn-cek-siasn').prop('disabled', false);
            },
            error:function (exception) {
                resetSiasnVerification();
                swal("Gagal", lookupErrorMessage(exception), "error");
                $('#btn-cek-siasn').html('<span class="fa fa-search"></span> Search');
                $('#btn-cek-siasn').prop('disabled', false);
            }
        });
    }
}

function eyePassword() {
    var show = $('#showPassword').prop('checked');
    if (show) {
        document.getElementById('myPassword').type = "text";
    } else {
        document.getElementById('myPassword').type = "password";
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

function check_contact() {
    var number = $('#phone_number').val();
    if (number.length < 10) {
        swal({
            title: "Failed!",
            text: "<b>Nomor minimal 10 karakter</b>",
            type: "error",
            html: true
        });
        return;
    }

    isNotProduction = $('#isNotProduction').val();
    
    if (isNotProduction) {
        check_telegram(number);
    } else {
        check_wa(number);
    }
}

$('#nip').on('input', function() {
    if (siasnVerified) {
        resetSiasnVerification();
    }
});

$('#type').on('change', function() {
    updateSubmitState();
});

setInterval(function () {
    var type = $('#type').val();
    if (type != '') {
        if (type == 'Pelaku Usaha') {
            $('#regis_type_detail').show();
            $('#nip_pegawas').hide();
            $('#type_detail').prop('required', true);
            $('#nip').prop('required', false);
            resetSiasnVerification();
        } else {
            $('#regis_type_detail').hide();
            $('#nip_pegawas').show();
            $('#type_detail').prop('required', false);
            $('#nip').prop('required', true);
            if (!siasnVerified) {
                setPengawasReadonlyState(false);
            }
            updateSubmitState();
        }
    }else{
        $('#regis_type_detail').hide();
        $('#nip_pegawas').hide();
        $('#type_detail').prop('required', false);
        $('#nip').prop('required', false);
        resetSiasnVerification();
    }
}, 100);

updateSubmitState();
</script>
@endsection
