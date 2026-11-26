{{--
    Pengingat masa berlaku password, tampil mulai 7 hari sebelum kedaluwarsa.
    Hanya untuk pemilik akun (bukan admin yang "login sebagai") dan tidak
    menghalangi halaman; setelah kedaluwarsa AuthSession yang memaksa ganti.
--}}
@php
    $passwordReminderDays = null;
    $passwordReminderAt = null;
    if (session()->has('id') && !(session()->has('admin_id') && session()->has('impersonation_token'))) {
        $passwordReminderUser = \App\Models\User::find(session('id'));
        if ($passwordReminderUser) {
            $passwordExpiry = app(\App\Services\Security\PasswordExpiry::class);
            $passwordReminderDays = $passwordExpiry->reminderDaysLeft($passwordReminderUser);
            if ($passwordReminderDays !== null) {
                $passwordReminderAt = $passwordExpiry->expiresAt($passwordReminderUser);
            }
        }
    }
@endphp
@if ($passwordReminderDays !== null && $passwordReminderAt !== null)
    <div class="alert alert-warning alert-dismissible fade show text-left mt-3" role="alert">
        <b>Pengingat:</b>
        @if ($passwordReminderDays === 0)
            password Anda akan kedaluwarsa hari ini
        @else
            password Anda akan kedaluwarsa dalam {{ $passwordReminderDays }} hari
        @endif
        ({{ IndonesianDate($passwordReminderAt->copy()->timezone(config('app.timezone'))->format('Y-m-d')) }}).
        <a href="{{ url('profile/password') }}" class="alert-link">Ganti sekarang</a>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
