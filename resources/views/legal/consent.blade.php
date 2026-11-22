@extends('layouts.auth')

@section('title', 'Persetujuan Syarat & Ketentuan')

@section('content')
@include('legal._style')
<div class="col-lg-6 col-md-8">
    <div class="sign_form legal-page">
        <h2>Syarat &amp; Ketentuan</h2>
        <p>
            Halo {{ $user->name }}, sebelum melanjutkan, mohon baca dan setujui Syarat &amp; Ketentuan serta Kebijakan Privasi
            {{ config('app.name') }} versi {{ $version }} (berlaku sejak {{ IndonesianDate($effective_date) }}).
        </p>
        <ul class="mb-3">
            <li><a href="{{ url('syarat-ketentuan') }}" target="_blank" rel="noopener">Baca Syarat &amp; Ketentuan</a></li>
            <li><a href="{{ url('kebijakan-privasi') }}" target="_blank" rel="noopener">Baca Kebijakan Privasi</a></li>
        </ul>

        @if ($impersonating)
            <div class="alert alert-warning text-left" role="alert">
                Anda sedang login sebagai pengguna ini. Persetujuan hanya dapat diberikan oleh pemilik akun.
            </div>
        @else
            {{ html()->form('POST', url('persetujuan-syarat-ketentuan'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->open() }}
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input @error('terms') is-invalid @enderror" name="terms" value="1" id="terms" required>
                    <label class="custom-control-label text-muted" for="terms">
                        Saya telah membaca dan menyetujui Syarat &amp; Ketentuan serta Kebijakan Privasi {{ config('app.name') }}, termasuk pemrosesan data pribadi saya
                        sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.
                    </label>
                </div>
                @error('terms')
                    <small class="text-danger" role="alert">{{ $message }}</small>
                @enderror
                <div class="ui search focus mt-15">
                    <button class="btn btn-block login-btn text-white" style="background: #004282 !important" type="submit" id="btn-submit">Setuju dan Lanjutkan</button>
                </div>
            {{ html()->closeModelForm() }}
            <p class="mb-0 mt-30">Tidak setuju? Anda tidak dapat melanjutkan penggunaan aplikasi. {{ html()->form('POST', url('logout'))->class('d-inline')->open() }}<button type="submit" class="btn btn-link p-0 align-baseline">Keluar</button>{{ html()->form()->close() }}</p>
        @endif
    </div>
    <div class="sign_footer"><img src="{{ asset('asse/images/logo.png') }}" height="20" alt="">@include('layouts.copyright')</div>
</div>
@endsection
