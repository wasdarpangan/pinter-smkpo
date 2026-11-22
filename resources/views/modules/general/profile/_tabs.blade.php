{{-- Settings tabs shared by profile/edit, change_phone, verify_email and password. $active: edit|change_phone|verify_email|password --}}
<nav aria-label="Pengaturan akun">
    <ul class="mc-tabs">
        @foreach (['edit' => 'Profil', 'change_phone' => 'Ubah Nomor HP', 'verify_email' => 'Verifikasi Email', 'password' => 'Kata Sandi'] as $key => $label)
            <li>
                <a href="{{ url('profile/'.$key) }}" class="{{ $active === $key ? 'active' : '' }}" @if ($active === $key) aria-current="page" @endif>{{ $label }}</a>
            </li>
        @endforeach
    </ul>
</nav>
