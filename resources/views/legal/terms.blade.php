@extends('legal._document')

@section('title', 'Syarat & Ketentuan')
@section('canonical_path', 'syarat-ketentuan')

@section('document')
<p>
    Syarat &amp; Ketentuan ini mengatur penggunaan {{ config('app.name') }} (Pembelajaran Terintegrasi Sistem Manajemen Keamanan Pangan Olahan),
    aplikasi pembelajaran berbasis web yang diselenggarakan oleh <strong>Direktorat Pengawasan Peredaran Pangan Olahan, Badan Pengawas Obat dan Makanan (BPOM)</strong>
    (selanjutnya disebut "Penyelenggara"). Dengan mendaftar dan/atau menggunakan aplikasi ini, Anda menyatakan telah membaca, memahami, dan menyetujui
    Syarat &amp; Ketentuan ini beserta <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a> yang merupakan bagian tidak terpisahkan darinya.
</p>

<h4 class="mt-4">1. Pengguna dan Akun</h4>
<ol>
    <li>Aplikasi diperuntukkan bagi peserta Pelaku Usaha dan Pengawas, serta pengelola (Admin) yang ditunjuk Penyelenggara.</li>
    <li>Anda wajib memberikan data yang benar, lengkap, dan terbaru saat pendaftaran, termasuk surat tugas yang sah. Data Pengawas diverifikasi terhadap data kepegawaian (SIASN).</li>
    <li>Akun bersifat pribadi. Anda bertanggung jawab menjaga kerahasiaan kata sandi dan kode OTP, serta atas seluruh aktivitas yang dilakukan melalui akun Anda. Dilarang meminjamkan, membagikan, atau memperjualbelikan akun.</li>
    <li>Pendaftaran baru selesai setelah verifikasi nomor WhatsApp dan email. Pendaftaran yang tidak diselesaikan akan dihapus beserta seluruh datanya setelah lebih dari {{ config('privacy.pending_registration_retention_days') }} hari sejak pendaftaran.</li>
</ol>

<h4 class="mt-4">2. Penggunaan Aplikasi</h4>
<ol>
    <li>Materi, soal, dan sertifikat disediakan untuk keperluan pembelajaran dan tidak boleh disalin, disebarluaskan, atau diperjualbelikan tanpa izin Penyelenggara.</li>
    <li>Pengguna dilarang:
        <ul>
            <li>melakukan kecurangan dalam pre test, kuis, post test, atau evaluasi, termasuk menggunakan akun atau bantuan orang lain;</li>
            <li>mengunggah file yang mengandung malware, kode berbahaya, atau konten yang melanggar hukum, kesusilaan, maupun hak pihak lain;</li>
            <li>mencoba mengakses data pengguna lain, mengganggu, atau menguji keamanan sistem tanpa izin tertulis Penyelenggara;</li>
            <li>menggunakan aplikasi untuk tujuan selain pembelajaran yang diselenggarakan Penyelenggara.</li>
        </ul>
    </li>
    <li>Sertifikat hanya diterbitkan sesuai ketentuan pelatihan yang berlaku dan hanya dapat diunduh oleh pemiliknya serta pengelola.</li>
</ol>

<h4 class="mt-4">3. Data Pribadi</h4>
<p>
    Penyelenggara memproses data pribadi Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
    Jenis data, tujuan pemrosesan, pihak ketiga, masa penyimpanan, dan hak Anda dijelaskan dalam <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a>.
    Permintaan akses, perbaikan, atau penghapusan data pribadi dapat diajukan melalui menu <strong>Tiket</strong> pada aplikasi.
</p>

<h4 class="mt-4">4. Sanksi</h4>
<p>
    Pelanggaran terhadap Syarat &amp; Ketentuan ini dapat mengakibatkan pembatalan hasil evaluasi atau sertifikat, penonaktifan, hingga penghapusan akun,
    tanpa mengurangi kemungkinan tindakan hukum sesuai peraturan perundang-undangan.
</p>

<h4 class="mt-4">5. Ketersediaan Layanan</h4>
<p>
    Penyelenggara berupaya menjaga aplikasi tetap tersedia dan aman, namun dapat melakukan pemeliharaan, perubahan fitur, atau penghentian sementara layanan.
    Pengiriman kode OTP bergantung pada layanan pihak ketiga (WhatsApp/Telegram dan email) yang berada di luar kendali Penyelenggara.
</p>

<h4 class="mt-4">6. Perubahan Syarat &amp; Ketentuan</h4>
<p>
    Penyelenggara dapat mengubah Syarat &amp; Ketentuan dan Kebijakan Privasi sesuai perkembangan kebutuhan dan peraturan perundang-undangan.
    Setiap perubahan diberi nomor versi dan tanggal berlaku baru. Perubahan berlaku bagi Anda setelah Anda menyetujui versi terbaru,
    yang akan diminta saat Anda masuk (login) ke aplikasi. Apabila Anda tidak menyetujui versi terbaru, Anda tidak dapat melanjutkan penggunaan aplikasi
    dan dapat mengajukan penghapusan akun melalui menu Tiket.
</p>

<h4 class="mt-4">7. Hukum yang Berlaku</h4>
<p>
    Syarat &amp; Ketentuan ini tunduk pada hukum Negara Republik Indonesia.
</p>
@endsection
