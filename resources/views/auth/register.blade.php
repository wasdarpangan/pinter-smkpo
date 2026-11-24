@extends('layouts.auth')

@section('title', 'Register')
@section('auth_split', 'true')
@section('auth_wide', 'true')

@section('content')
<div class="thm-auth__head">
    <h1 class="thm-auth__title">Daftar</h1>
    <p class="thm-auth__lead">Buat akun {{ config('app.name') }} dan mulai belajar. Kolom bertanda <span class="thm-field__req">*</span> wajib diisi.</p>
</div>

@include('auth.partials.alerts', ['warningLinks' => true])

{{ html()->form('POST', url('register'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->acceptsFiles()->open() }}
    <fieldset class="thm-auth__group">
        <legend class="thm-auth__group-title">Jenis pendaftaran</legend>
        <div class="thm-field">
            <label class="thm-field__label" for="type">Jenis pendaftaran <span class="thm-field__req">*</span></label>
            {{ html()->select('type', $data['type_regis'], null)->attributes(['class' => $errors->has('type') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'type'])->placeholder('Pilih jenis pendaftaran') }}
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field" id="regis_type_detail" style="display: none;">
            <label class="thm-field__label" for="type_detail">Jenis pelaku usaha <span class="thm-field__req">*</span></label>
            {{ html()->select('type_detail', $data['type_regis_detail'], null)->attributes(['class' => $errors->has('type_detail') ? 'custom-select is-invalid' : 'custom-select', 'id' => 'type_detail'])->placeholder('Pilih jenis pelaku usaha') }}
            @error('type_detail')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field" id="nip_pegawas" style="display: none;">
            <label class="thm-field__label" for="nip">NIP Pengawas <span class="thm-field__req">*</span></label>
            <div class="input-group">
                <input class="form-control @error('nip') is-invalid @enderror" maxlength="18" type="text" inputmode="numeric" name="nip" id="nip" placeholder="18 digit NIP" value="{{ old('nip') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-primary" id="btn-cek-siasn" onclick="check_siasn();"><span class="fa fa-search"></span> SIASN</button>
                </div>
            </div>
            <small class="thm-field__hint">Data pegawai diambil dari SIASN dan dikunci setelah terverifikasi.</small>
            @error('nip')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </fieldset>

    <fieldset class="thm-auth__group">
        <legend class="thm-auth__group-title">Data diri</legend>
        <div class="thm-field">
            <label class="thm-field__label" for="name">Nama lengkap <span class="thm-field__req">*</span></label>
            <input class="form-control @error('name') is-invalid @enderror" type="text" name="name" id="name" placeholder="Contoh: Rina Kartika" value="{{ old('name') }}" autocomplete="name">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="nik">NIK <span class="thm-field__req">*</span></label>
            <input class="form-control @error('nik') is-invalid @enderror" type="text" inputmode="numeric" maxlength="18" name="nik" id="nik" placeholder="Nomor Induk Kependudukan" value="{{ old('nik') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)">
            @error('nik')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="address">Alamat lengkap <span class="thm-field__req">*</span></label>
            <input class="form-control @error('address') is-invalid @enderror" type="text" name="address" id="address" placeholder="Alamat sesuai domisili" value="{{ old('address') }}" autocomplete="street-address">
            @error('address')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </fieldset>

    <fieldset class="thm-auth__group">
        <legend class="thm-auth__group-title">Kontak</legend>
        <div class="thm-field">
            <label class="thm-field__label" for="email">Email aktif <span class="thm-field__req">*</span></label>
            <input class="form-control @error('email') is-invalid @enderror" type="email" name="email" id="email" placeholder="Contoh: nama@contoh.go.id" value="{{ old('email') }}" autocomplete="email">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="phone_number">Nomor WhatsApp aktif <span class="thm-field__req">*</span></label>
            <div class="input-group">
                <input class="form-control @error('phone_number') is-invalid @enderror" maxlength="15" type="text" inputmode="numeric" name="phone_number" id="phone_number" placeholder="Contoh: 081234567890" value="{{ old('phone_number') }}" onkeypress="return (event.charCode >= 48 && event.charCode <= 57)" autocomplete="tel">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-primary" id="btn-cek-wa" onclick="check_contact();"><span class="fa fa-search"></span> Cek Nomor</button>
                </div>
            </div>
            <small class="thm-field__hint">Nomor ini akan digunakan sebagai media notifikasi!</small>
            @error('phone_number')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </fieldset>

    <fieldset class="thm-auth__group">
        <legend class="thm-auth__group-title">Instansi / perusahaan</legend>
        <div class="thm-field">
            <label class="thm-field__label" for="company_name">Nama perusahaan / instansi <span class="thm-field__req">*</span></label>
            <input class="form-control @error('company_name') is-invalid @enderror" type="text" name="company_name" id="company_name" placeholder="Nama perusahaan Anda" value="{{ old('company_name') }}" autocomplete="organization">
            @error('company_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="position">Jabatan <span class="thm-field__req">*</span></label>
            <input class="form-control @error('position') is-invalid @enderror" type="text" name="position" id="position" placeholder="Jabatan Anda" value="{{ old('position') }}" maxlength="350" autocomplete="organization-title">
            @error('position')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="file_letter_assignment">Surat Penugasan <span class="thm-field__req">*</span></label>
            <input type="file" class="form-control @error('file_letter_assignment') is-invalid @enderror" name="file_letter_assignment" id="file_letter_assignment" {!! uploadPolicy()->attributesHtml('register_letter') !!}>
            <small class="thm-field__hint">Upload <b>Surat Penugasan</b>. {{ uploadPolicy()->hint('register_letter') }}</small>
            @error('file_letter_assignment')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </fieldset>

    <fieldset class="thm-auth__group">
        <legend class="thm-auth__group-title">Kata sandi</legend>
        <div class="thm-field">
            <label class="thm-field__label" for="myPassword">Kata sandi <span class="thm-field__req">*</span></label>
            <div class="thm-password">
                <input class="form-control @error('password') is-invalid @enderror" type="password" name="password" id="myPassword" placeholder="Kata sandi" autocomplete="new-password">
                <button type="button" class="thm-password__toggle" data-password-toggle="myPassword" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
            </div>
            <small class="thm-field__hint">Kata Sandi minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka dan karakter spesial (salah satu dari: @ $ ! % * # ? &amp;)!</small>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="thm-field">
            <label class="thm-field__label" for="myPasswordConfirm">Konfirmasi kata sandi <span class="thm-field__req">*</span></label>
            <div class="thm-password">
                <input class="form-control @error('password_confirmation') is-invalid @enderror" type="password" name="password_confirmation" id="myPasswordConfirm" placeholder="Ketik ulang kata sandi" autocomplete="new-password">
                <button type="button" class="thm-password__toggle" data-password-toggle="myPasswordConfirm" aria-pressed="false" aria-label="Tampilkan kata sandi"><i class="uil uil-eye" aria-hidden="true"></i></button>
            </div>
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </fieldset>

    <div class="thm-field">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input @error('terms') is-invalid @enderror" name="terms" value="1" id="terms" required {{ old('terms') ? 'checked' : '' }}>
            <label class="custom-control-label" for="terms">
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
    <div class="thm-field">
        {!! Captcha::display() !!}
        @error('g-recaptcha-response')
            <small class="text-danger" role="alert">{{ $message }}</small>
        @enderror
    </div>
    <button class="btn btn-primary btn-block login-btn" type="submit" id="btn-submit">Kirim pendaftaran</button>
{{ html()->closeModelForm() }}

<p class="thm-auth__alt">Sudah punya akun? <a href="{{ url('login') }}">Masuk</a></p>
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
            if (data.status == 'OK') {
                swal("Telegram Valid!", "Bot Telegram terhubung.", "success");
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
