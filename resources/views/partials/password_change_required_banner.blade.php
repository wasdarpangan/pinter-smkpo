{{--
    Shown on the result page of an exam that ended while the password had to be
    changed (expired, or set/reset by an admin). The score stays visible; every
    other page still leads to profile/password (AuthSession). Not dismissible.
--}}
@php
    $passwordChangeReason = null;
    if (session()->has('id') && !(session()->has('admin_id') && session()->has('impersonation_token'))) {
        $passwordChangeUser = \App\Models\User::find(session('id'));
        if ($passwordChangeUser) {
            $passwordChangeReason = app(\App\Services\Security\PasswordExpiry::class)->reason($passwordChangeUser);
        }
    }
@endphp
@if ($passwordChangeReason !== null)
    <div class="mc-pw-alert" role="alert">
        <i class="uil uil-lock mc-pw-alert__icon" aria-hidden="true"></i>
        <div class="mc-pw-alert__text">
            @if ($passwordChangeReason === \App\Services\Security\PasswordExpiry::REASON_ADMIN)
                <strong>Password Anda telah diatur oleh Admin.</strong>
            @else
                <strong>Password Anda sudah kedaluwarsa.</strong>
            @endif
            Ganti password untuk melanjutkan.
            <small>Nilai ujian Anda sudah tersimpan. Halaman lain baru dapat dibuka setelah password diganti.</small>
        </div>
        <a href="{{ url('profile/password') }}" class="dsb-btn mc-pw-alert__btn">Ganti Password</a>
    </div>
@endif
