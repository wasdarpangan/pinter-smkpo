@extends('legal._document')

@section('title', 'Kebijakan Privasi')
@section('canonical_path', 'kebijakan-privasi')

@section('document')
<p>
    Kebijakan Privasi ini menjelaskan bagaimana <strong>Direktorat Pengawasan Peredaran Pangan Olahan, Badan Pengawas Obat dan Makanan (BPOM)</strong>,
    selaku pengendali data pribadi, memproses data pribadi pengguna {{ config('app.name') }} sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.
</p>

<h4 class="mt-4">1. Data yang Kami Kumpulkan</h4>
<ul>
    <li><strong>Data pendaftaran dan profil:</strong> nama, Nomor Induk Kependudukan (NIK), alamat email, nomor WhatsApp, alamat, nama perusahaan/instansi, jabatan, jenis peserta, NIP (khusus Pengawas), foto profil (opsional), serta file surat tugas (PDF). Kata sandi hanya disimpan dalam bentuk hash.</li>
    <li><strong>Data dari sumber lain:</strong> untuk Pengawas, nama, jabatan, email, unit kerja, dan NIP diambil dari SIASN (Sistem Informasi ASN) berdasarkan NIP yang dimasukkan.</li>
    <li><strong>Data pembelajaran:</strong> pelatihan yang diikuti, progres, jawaban dan nilai evaluasi, survei, ulasan/feedback, komentar, serta sertifikat beserta nomornya.</li>
    <li><strong>Data layanan:</strong> tiket bantuan beserta lampirannya.</li>
    <li><strong>Data teknis:</strong> alamat IP, jenis perangkat, sistem operasi, browser, halaman yang dikunjungi, waktu akses, dan catatan aktivitas di aplikasi. Isi formulir (termasuk kata sandi dan kode OTP) tidak disimpan dalam log.</li>
    <li><strong>Bukti persetujuan:</strong> versi Syarat &amp; Ketentuan/Kebijakan Privasi yang Anda setujui, waktu, alamat IP, dan browser saat persetujuan diberikan.</li>
</ul>

<h4 class="mt-4">2. Tujuan dan Dasar Pemrosesan</h4>
<p>Data diproses berdasarkan persetujuan Anda dan pelaksanaan tugas Penyelenggara, untuk:</p>
<ul>
    <li>verifikasi identitas dan pendaftaran akun, termasuk pengiriman kode OTP;</li>
    <li>penyelenggaraan pembelajaran, evaluasi, dan penerbitan sertifikat;</li>
    <li>layanan bantuan melalui tiket dan komunikasi terkait pelatihan;</li>
    <li>keamanan aplikasi, pencegahan penyalahgunaan, dan audit;</li>
    <li>pelaporan dan evaluasi program secara agregat.</li>
</ul>

<h4 class="mt-4">3. Pihak Ketiga</h4>
<p>Untuk menjalankan layanan, data tertentu dikirim kepada atau diproses oleh:</p>
<ul>
    <li><strong>SIASN:</strong> pencocokan data Pengawas berdasarkan NIP;</li>
    <li><strong>Gateway WhatsApp/Telegram dan penyedia email:</strong> pengiriman kode OTP dan pemberitahuan ke nomor dan email Anda;</li>
    <li><strong>Google reCAPTCHA:</strong> pencegahan penyalahgunaan formulir; Google dapat memproses alamat IP, data browser, dan cookie miliknya;</li>
    <li><strong>Google Fonts:</strong> pemuatan huruf tampilan; alamat IP Anda terkirim ke Google saat halaman dimuat.</li>
</ul>
<p>Data pribadi Anda tidak dijual dan tidak digunakan untuk iklan.</p>

<h4 class="mt-4">4. Cookie</h4>
<p>
    Aplikasi hanya menggunakan cookie esensial, yaitu cookie sesi login dan cookie keamanan formulir (CSRF), serta cookie dari Google reCAPTCHA.
    Kami tidak menggunakan cookie analitik maupun iklan. Cookie sesi bersifat <em>HttpOnly</em> sehingga tidak dapat dibaca oleh skrip di halaman.
    Pilihan "Mengerti" pada pemberitahuan cookie disimpan di penyimpanan lokal browser Anda.
</p>

<h4 class="mt-4">5. Masa Penyimpanan</h4>
<ul>
    <li>Data disimpan selama Anda terdaftar sebagai pengguna, termasuk saat akun berstatus tidak aktif.</li>
    <li>Saat akun dihapus, data pribadi Anda dihapus atau dianonimkan (surat tugas, foto profil, sertifikat, data pembelajaran, tiket beserta lampirannya). Catatan aktivitas tanpa identitas pribadi tetap disimpan untuk keamanan dan audit.</li>
    <li>Komentar dan tanda suka pada pelatihan tetap ditampilkan dengan nama "Pengguna terhapus"; isi komentar tidak diubah. Hindari menuliskan data pribadi di komentar.</li>
    <li>Log kunjungan (alamat IP, browser, halaman, dan waktu akses) disimpan tanpa identitas akun untuk statistik dan keamanan. Alamat IP dan data browser pada log kunjungan dikosongkan setelah lebih dari {{ config('privacy.visit_log_retention_days') }} hari; yang tersisa hanya catatan waktu dan halaman untuk statistik.</li>
    <li>Pendaftaran yang tidak diselesaikan dihapus beserta seluruh datanya setelah lebih dari {{ config('privacy.pending_registration_retention_days') }} hari sejak pendaftaran.</li>
</ul>

<h4 class="mt-4">6. Keamanan Data</h4>
<p>
    Kami menerapkan langkah pengamanan teknis dan organisasi yang wajar, antara lain enkripsi koneksi (HTTPS), penyimpanan kata sandi dalam bentuk hash,
    kode OTP berbatas waktu, pembatasan percobaan, pemeriksaan file unggahan, dan pembatasan akses data sesuai peran.
    Apabila terjadi kegagalan pelindungan data pribadi, Penyelenggara akan menyampaikan pemberitahuan sesuai ketentuan peraturan perundang-undangan.
</p>

<h4 class="mt-4">7. Hak Anda</h4>
<p>Sesuai UU Pelindungan Data Pribadi, Anda berhak untuk:</p>
<ul>
    <li>mendapatkan informasi dan mengakses salinan data pribadi Anda;</li>
    <li>memperbarui atau memperbaiki data yang tidak akurat (sebagian dapat dilakukan langsung di menu Profil);</li>
    <li>meminta penghapusan data pribadi dan akun Anda;</li>
    <li>menarik kembali persetujuan pemrosesan data, dengan konsekuensi akun tidak dapat digunakan lagi.</li>
</ul>
<p>Permintaan akses, perbaikan, atau penghapusan data pribadi dapat diajukan melalui menu <strong>Tiket</strong> pada aplikasi.</p>

<h4 class="mt-4">8. Perubahan Kebijakan</h4>
<p>
    Kebijakan Privasi ini dapat diubah sesuai perkembangan kebutuhan dan peraturan. Setiap perubahan diberi nomor versi baru dan berlaku setelah Anda
    menyetujui versi terbaru saat masuk ke aplikasi.
</p>
@endsection
