{{-- Notifikasi cookie untuk pengunjung pertama kali (informatif, tanpa opt-in:
     aplikasi hanya memakai cookie esensial dan cookie Google reCAPTCHA). Status
     "Mengerti" disimpan di localStorage browser, tidak dikirim ke server. --}}
<div id="cookie-notice" role="region" aria-label="Pemberitahuan cookie" style="display: none; position: fixed; left: 0; right: 0; bottom: 0; z-index: 2000; background: #1f2d3d; color: #ffffff; padding: 12px 16px; box-shadow: 0 -2px 8px rgba(0,0,0,.2);">
    <div style="max-width: 1100px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;">
        <p style="margin: 4px 12px 4px 0; flex: 1 1 400px; font-size: 13px; line-height: 1.5; color: #ffffff;">
            {{ config('app.name') }} menggunakan cookie esensial (sesi login dan keamanan formulir) serta cookie Google reCAPTCHA untuk mencegah penyalahgunaan.
            Kami tidak menggunakan cookie iklan maupun analitik. Selengkapnya baca
            <a href="{{ url('kebijakan-privasi') }}" target="_blank" rel="noopener" style="color: #9fd3ff; text-decoration: underline;">Kebijakan Privasi</a>.
        </p>
        <button type="button" id="cookie-notice-accept" class="btn btn-sm" style="background: #004282; color: #ffffff; margin: 4px 0;">Mengerti</button>
    </div>
</div>
<script>
    (function () {
        var key = 'pinter_cookie_notice_v1';
        var notice = document.getElementById('cookie-notice');
        var seen = false;
        try { seen = window.localStorage.getItem(key) === '1'; } catch (e) {}
        if (!seen) {
            notice.style.display = 'block';
        }
        document.getElementById('cookie-notice-accept').addEventListener('click', function () {
            try { window.localStorage.setItem(key, '1'); } catch (e) {}
            notice.style.display = 'none';
        });
    })();
</script>
