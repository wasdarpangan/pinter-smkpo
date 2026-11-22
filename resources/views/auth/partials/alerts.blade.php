{{-- Flash messages on the sign-in pages. Messages are built by the controllers as
     HTML with escaped data (same as layouts.notification). $warningLinks adds the
     Login / Lupa Password links under a warning (registration page). --}}
@if (session()->has('success'))
    <div class="alert alert-success alert-dismissible fade show text-left" role="alert">
        <h3 class="alert-heading mb-1">Sukses!</h3>
        {!! session('success') !!}
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
@if (session()->has('warning'))
    <div class="alert alert-warning alert-dismissible fade show text-left" role="alert">
        <h3 class="alert-heading mb-1">Peringatan!</h3>
        {!! session('warning') !!}
        @if (!empty($warningLinks))
            <br><a href="{{ url('login') }}" class="alert-link">Masuk ke halaman Login</a>
            &middot; <a href="{{ url('password/reset') }}" class="alert-link">Lupa Password</a>
        @endif
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
@if (session()->has('failed'))
    <div class="alert alert-danger alert-dismissible fade show text-left" role="alert">
        <h3 class="alert-heading mb-1">Gagal!</h3>
        {!! session('failed') !!}
        <button type="button" class="close" data-dismiss="alert" aria-label="Tutup">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
