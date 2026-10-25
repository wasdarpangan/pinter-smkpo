{{--
    Pengingat non-blocking verifikasi email. Tampil hanya bila email
    pemilik akun belum terverifikasi dan channel email tersedia; tidak pernah
    menghalangi halaman.
--}}
@php($bannerUser = \App\Models\User::find(session('id')))
@if($bannerUser && app(\App\Services\Otp\EmailVerification::class)->isUsable($bannerUser))
    <div class="alert alert-warning alert-dismissible fade show text-left" role="alert">
        <h3 class="alert-heading mb-1">Verifikasi email Anda</h3>
        Email <b>{{ $bannerUser->email }}</b> belum terverifikasi. Verifikasi sekarang untuk
        mengamankan akun Anda.
        <a href="{{ url('profile/verify_email') }}" class="alert-link">Verifikasi sekarang</a>.
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
