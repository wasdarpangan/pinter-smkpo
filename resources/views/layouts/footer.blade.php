{{-- Footer of layouts app and course (styles: .app-footer in public/css/theme.css).
     Sits at the bottom of the screen on short pages and follows the content on long ones. --}}
<footer class="app-footer">
    <span>&copy; {{ now()->year }} <a href="https://peredaranpangan.pom.go.id/" target="_blank" rel="noopener">Direktorat Pengawasan Peredaran Pangan Olahan BPOM</a></span>
    <nav class="app-footer__links" aria-label="Kebijakan">
        <a href="{{ url('syarat-ketentuan') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
        <a href="{{ url('kebijakan-privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>
    </nav>
</footer>
