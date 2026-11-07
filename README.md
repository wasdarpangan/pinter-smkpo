# PINTER SMKPO

**Pembelajaran Terintegrasi Sistem Manajemen Keamanan Pangan Olahan** adalah aplikasi pembelajaran berbasis web untuk peserta Pelaku Usaha dan Pengawas. Aplikasi menyediakan materi, pre test, kuis, post test, evaluasi pembelajaran, dan sertifikat PDF, serta pengelolaan dan monitoring oleh admin.

Dokumentasi ini mengikuti kode dalam repository. Keberhasilan instalasi, migrasi pada database kosong, integrasi eksternal, dan seluruh alur bisnis tetap perlu diverifikasi di lingkungan tujuan.

## Proses bisnis

**Landing page publik (`/`, route `landing`):** pengunjung tanpa login melihat penjelasan aplikasi, statistik, kartu pelatihan terbit, cara belajar, dan FAQ, beserta tombol **Masuk** (`/login`) dan **Daftar** (`/register`). User yang sudah login tetap melihat landing page dengan tombol **Ke Dashboard**. Statistik hanya berupa angka agregat: **Peserta Aktif** (`users` role `Peserta`, status `Aktif`, belum dihapus), **Pelatihan Tersedia** (pelatihan induk terbit dan belum dihapus, sama dengan aturan katalog), dan **Bank Soal** (baris `courses` berupa pelatihan induk terbit atau submateri dari pelatihan induk terbit, keduanya belum dihapus, yang memiliki minimal 1 soal aktif). Statistik dan kartu pelatihan di-cache di Redis yang sama dengan cache pengaturan (Upstash lalu Redis lokal, terenkripsi, TTL 60 menit) dengan keterangan "Diperbarui" sesuai waktu data dibaca. Bila Redis tidak dikonfigurasi, tidak dapat dihubungi, atau dapat dihubungi (PING berhasil) tetapi menolak/gagal menyimpan data (misalnya kehabisan memori atau disk penuh), hasilnya disimpan 5 menit di cache lokal (store `file`, `config/cache.php` `landing_fallback_store`) yang diperiksa lebih dulu, sehingga selama Redis bermasalah hanya satu request per 5 menit yang menunggu timeout ping Redis dan membaca database. Route `/` dibatasi `RATE_LIMIT_LANDING_PER_MINUTE` per IP (default 120). Bila database gagal, statistik tampil "Belum tersedia" dan kegagalan tidak di-cache. Bagian kontak sengaja belum ditampilkan sampai kontak resmi tersedia; isi FAQ hanya memuat perilaku sistem yang sudah ada. Semua pengalihan "harus login" (sesi berakhir, akun nonaktif, login gagal, logout, reset password berhasil) menuju `/login` agar pesannya tampil. Kode: `LandingController`, `Services/Landing/LandingStatistics`, `resources/views/landing/index.blade.php`, `public/css/landing.css`, `public/js/landing.js`.

1. **Registrasi:** peserta mengisi identitas, perusahaan/instansi, jenis peserta, nomor kontak, dan surat tugas. Pengawas juga melalui pemeriksaan NIP melalui SIASN. Akun dibuat dengan status `Pengajuan`, lalu menjadi `Aktif` setelah **verifikasi OTP WhatsApp** (Telegram di non-production) **dan verifikasi OTP email**. Langkah email dilewati otomatis bila layanan email tidak tersedia; email yang belum terverifikasi diminta lewat pengingat di dashboard/profil. Peserta **wajib menyetujui Syarat & Ketentuan dan Kebijakan Privasi** (checkbox di form, divalidasi di server); versi dan waktu persetujuan tercatat pada akun. Pendaftaran yang tidak diselesaikan dihapus beserta datanya setelah lebih dari 30 hari (lihat [Privasi dan data pribadi](#privasi-dan-data-pribadi)).
2. **Masuk dan memilih pembelajaran:** peserta mengakses dashboard dan katalog pelatihan. Pelatihan yang diikuti tercatat sebagai `CourseUser` dan ditampilkan di menu pembelajaran peserta.
3. **Belajar dan mengerjakan evaluasi:** alur mencakup `Belum Aktif`, `Pre Test`, `Selesai Pre Test`, `Pembelajaran`, `Kuis`, `Selesai Kuis`, `Post Test`, dan `Selesai Post Test`. Urutan materi/submateri dan keberadaan kuis mengikuti konfigurasi pelatihan. Nilai dibandingkan dengan `score_min` pada kuis untuk menentukan `Lulus`/`Tidak Lulus`; tersedia alur pengulangan.
   Soal setiap Pre Test, Kuis, dan Post Test diambil acak dari bank soal pelatihan, satu kali per pengerjaan, lalu disimpan sehingga urutan soal tetap sama saat halaman dimuat ulang. Dalam satu pengerjaan tidak ada soal yang muncul dua kali, termasuk bila halaman dibuka bersamaan di dua tab. Antar pengerjaan peserta yang sama (Pre Test lalu Post Test, Post Test ulang, pelatihan ulang), soal yang belum pernah keluar didahulukan; soal lama baru dipakai lagi bila bank soal tidak cukup (praktisnya hanya setelah Pelatihan Ulang). Soal kembar, yaitu teks pertanyaan **dan** opsi jawaban sama (huruf besar/kecil, spasi, tanda baca, dan urutan opsi diabaikan; simbol seperti `<`, `>`, `=`, `%` tetap diperhitungkan), dihitung sebagai satu soal, termasuk soal yang sudah dihapus lalu di-upload ulang. Halaman ujian, jawaban, dan langkah belajar hanya bisa dibuka pemilik pendaftaran; Admin/Super Admin hanya dapat membuka halaman yang bersifat tampilan (hasil ujian, preview, halaman selesai). Jenis ujian saat menyimpan jawaban diambil dari soal yang tersimpan, bukan dari form, dan jawaban hanya diterima selama ujian tersebut sedang berjalan; setelah selesai, jawaban dan hasil tidak bisa diubah. Halaman hasil ujian hanya menampilkan nilai (tidak menyimpan apa pun) dan hanya untuk kuis milik pendaftaran tersebut. Post Test ulang dan Pelatihan Ulang hanya dapat dijalankan sesuai tombol di halaman hasil: pelatihan bertipe banyak submateri, status `Selesai Post Test` dengan hasil `Tidak Lulus`, Post Test ulang bila baru gagal sekali, Pelatihan Ulang setelah gagal dua kali. Kode: `Services/Exam/QuestionDraw`, `MyCourseController`.
   **Materi tidak dapat dilewati** (diperiksa di server, bukan hanya tampilan): konten berikutnya baru bisa dibuka setelah konten sebelumnya selesai; kuis submateri, submateri berikutnya, dan Post Test baru terbuka setelah semua materi sebelumnya selesai. Membuka materi lewat URL yang belum boleh dibuka diarahkan kembali ke materi yang seharusnya, disertai pesan. Konten dianggap **selesai** bila: video diputar sampai minimal 90% durasi di player **dan** halaman video sudah terbuka minimal 90% dari durasi video (dihitung server sejak konten pertama kali dibuka; durasi dibaca server dari file video saat upload dengan `james-heinrich/getid3`). Seek tetap boleh untuk berpindah bagian, tetapi tidak mempercepat status selesai, dan request "selesai" yang dikirim langsung sebelum waktunya ditolak. Contoh: video 20 menit baru bisa selesai setelah halamannya terbuka minimal 18 menit. Video yang durasinya tidak terbaca dari file (admin mendapat peringatan saat upload, dan `content:video-duration` melaporkannya) hanya memakai syarat 90% di player sampai video di-upload ulang; untuk video tersebut request "selesai" yang dikirim langsung tetap diterima. Fallback ini diterima pemilik produk; video embed/iframe dibuka minimal selama durasi yang diisi admin (dihitung server sejak konten pertama kali dibuka); dokumen PDF/PPT/DOC dikonfirmasi peserta dengan tombol **Tandai selesai & lanjut**. Video yang tidak dapat diputar browser menampilkan tombol konfirmasi yang sama. Materi yang sudah selesai boleh dibuka ulang, dan submateri yang sudah selesai boleh ditinjau lagi. Halaman belajar menampilkan tanda ✓ untuk materi selesai, keterangan "Selesaikan materi sebelumnya" pada materi terkunci, tombol **Materi Sebelumnya**, dan progress bar pelatihan ("x dari y materi selesai"). Status selesai disimpan di `course_user_contents.is_done`/`is_done_at`, terpisah dari `is_view` (pernah dibuka); saat migrasi, konten yang sudah pernah dibuka dianggap selesai sehingga peserta yang sedang belajar tidak terkunci. Langkah "Pembelajaran Selanjutnya"/"Lanjut Post Test" (`mycourse/process`) dan penanda selesai (`mycourse/content_done`) hanya menerima POST + CSRF, dan submateri berikutnya selalu dipilih server. Konten yang dihapus admin tidak lagi tampil maupun menjadi syarat. Kode: `Services/Learning/LearningGate`, `MyCourseController` (`learn`, `content_done`, `quiz`, `post`, `process`), `public/js/learning-progress.js`.
   **Materi pelatihan bersifat private** dan tidak disediakan untuk diunduh. File materi baru disimpan di `storage/app/course/content` (disk `local`, tidak terjangkau lewat `/storage`) dan hanya disajikan oleh route ber-login: `mycourse/file?cuc_id=` untuk peserta pemilik pendaftaran yang sudah membuka konten tersebut (serta Admin/Super Admin untuk Preview Materi), dan `master/course/{id}/content/file?id=` untuk admin. File disajikan `inline` (mendukung HTTP Range untuk seek video) dengan `X-Content-Type-Options: nosniff`. Viewer PPT/DOC (Office Online) mengambil file dari server Microsoft tanpa sesi login, jadi memakai URL bertanda tangan relatif yang berlaku **5 menit** (`materi/office/{id}/{nama}`). Ini **pengecualian yang disetujui** terhadap aturan "materi hanya untuk user yang login": selama 5 menit link tersebut dapat dibuka siapa pun yang memegangnya (mis. bila dibagikan peserta), dan file PPT/DOC dikirim ke server Microsoft untuk ditampilkan. PDF dan video tidak terkena pengecualian ini. Tombol download/print viewer PDF (`wai/flipbook`) dimatikan lewat override `resources/views/vendor/flipbook/pdfs/view.blade.php`. Viewer `/pdf` hanya untuk user yang login dan hanya menerima URL dari host aplikasi sendiri (`config/flipbook.php`, `FlipbookSameHost`); route paket `/pdf/remote`, yang mengambil URL apa pun dari sisi server (celah SSRF), selalu `404` (`routes/web.php`). Karena itu `APP_URL` harus sama dengan domain yang dipakai users. Video tidak menampilkan tombol download maupun menu klik kanan. Ini bersifat **deterrent**: apa pun yang tampil di browser tetap bisa direkam/disimpan pengguna, dan URL bertanda tangan bisa dibagikan selama masa berlakunya. File materi lama tetap terbaca dari disk `public` sampai dipindah dengan `php artisan content:make-private` (lihat [Checklist sebelum deploy](#checklist-sebelum-deploy)). Kode: `Services/Learning/ContentFile`, `MaterialFileController`.
4. **Feedback dan sertifikat:** peserta mengisi rating survei dan feedback. Penyimpanan feedback mengubah status menjadi `Selesai`, mengaktifkan sertifikat, dan menghasilkan nomor sertifikat tahunan. Sertifikat dapat ditampilkan/diunduh sebagai PDF (`mycourse/certificate`) **hanya oleh pemilik sertifikat (peserta yang memperolehnya) serta Admin/Super Admin**; user lain mendapat `403`. Kode penerbitan berada di `MyCourseController`; jangan menganggap kelulusan saja otomatis menerbitkan sertifikat.
5. **Administrasi:** pengelola menyiapkan kategori, pelatihan, submateri, konten, pertanyaan, kuis, survei, dan konfigurasi sertifikat; mengelola pengguna; memonitor pembelajaran dan ulasan; serta mengekspor data.
6. **Fitur pendukung:** profil peserta, tiket, berbagi dokumen (Informasi SMKPO), kalender kegiatan, pengaturan aplikasi/gateway, dan log aktivitas. Kalender kegiatan dikelola Admin/Super Admin di menu Master > Kalender Kegiatan (`master/event/*`, Peserta mendapat `403`) dan dapat dilihat semua user yang login di menu Kalender Acara (`event/index`). Tanggal kegiatan divalidasi di server (format `YYYY-MM-DD - YYYY-MM-DD`, tanggal selesai tidak boleh sebelum tanggal mulai); filter bulan menampilkan kegiatan yang rentang tanggalnya beririsan dengan bulan tersebut; kegiatan yang sudah dihapus tidak tampil dan tidak dapat diubah (`404`). Judul dan deskripsi di kalender ditampilkan sebagai teks. Kode: `MasterDataController::event`, `EventController`.
   **Informasi SMKPO** bersifat informasi umum: file tetap publik di `/storage/sharing/...`. Upload oleh admin divalidasi di server (tipe dan ukuran mengikuti [Batas upload](#batas-upload); ekstensi nama file harus termasuk format yang diizinkan, dan isi file harus cocok dengan salah satu format yang diizinkan untuk upload tersebut), disimpan dengan nama unik sehingga file bernama sama tidak saling menimpa, dan judulnya memakai nama file asli. Download memakai judul tersebut sebagai nama file; entri folder, file yang hilang, atau path di luar folder `sharing/` menghasilkan `404`. Kode: `SharingController::document`, `FileSmkpoController`.

Peran yang dikenali helper aplikasi adalah `Super Admin`, `Admin`, dan `Peserta`. Middleware `AuthSession` membaca ulang akun setiap request: perubahan role (misalnya admin diturunkan menjadi `Peserta`) berlaku pada request berikutnya, dan akun yang sudah tidak `Aktif` atau dihapus langsung keluar dari sesinya. Pengecualian: saat admin "login sebagai" user, sesi tetap berjalan walau user tersebut belum aktif, dan role yang dipakai adalah role user tersebut. Selama itu, akun admin aslinya diperiksa setiap request: bila admin tersebut tidak lagi `Aktif`, dihapus, atau bukan Admin/Super Admin, sesi diakhiri. Pemeriksaan akses tersebar pada middleware, controller, dan helper; keberadaan nama peran tidak berarti semua route telah diuji otorisasinya.

## Arsitektur dan struktur

| Lokasi | Fungsi |
| --- | --- |
| `app/Http/Controllers` | Proses autentikasi, pembelajaran, sertifikat, administrasi, monitoring, dan integrasi |
| `app/Models` | Model Eloquent untuk pengguna, pelatihan, progres, evaluasi, sertifikat, dan data pendukung |
| `app/Helpers` | Helper peran, konversi, referensi, dan integrasi/utilitas |
| `routes/web.php` | Route utama aplikasi, termasuk beberapa respons JSON |
| `routes/api.php` | Route `/api/user` dengan middleware Sanctum |
| `resources/views` | Tampilan Blade |
| `setup.sh`, `run.sh`, `migrate.sh`, `build.sh`, `stop.sh`, `scripts/common.sh` | Setup lokal, menjalankan aplikasi, migrasi database, serta start/stop Docker |
| `public` | Document root web, aset aplikasi dan pustaka tampilan |
| `database/migrations`, `database/seeders` | Skema database dan seeder |
| `storage` | Upload, cache, session, log, dan hasil runtime; perlu persistensi |
| `tests`, `phpunit.xml` | Konfigurasi dan tes PHPUnit |

Backend memakai Laravel 13.38 dan PHP 8.4 (lihat [Keamanan runtime PHP](#keamanan-runtime-php) untuk versi minimum). Konfigurasi contoh memakai PostgreSQL; jangan mengasumsikan kompatibilitas MySQL tanpa pengujian query dan migrasi. Frontend memakai Blade, jQuery, dan aset statis di `public/` (`public/asse`, `public/js`, `public/css`). Pembuatan PDF memakai Dompdf dan ekspor spreadsheet memakai Laravel Excel.

### Keamanan runtime PHP

- **Versi minimum.** Untuk rilis upstream PHP 8.4, minimum aman adalah **8.4.27**. Rilis sebelumnya rentan terhadap CVE-2026-109618 dan CVE-2026-109619 (remote code execution tanpa autentikasi); sumber: [PHP 8.4.27 Released](https://www.php.net/releases/8_4_27.php) dan [Canadian Centre for Cyber Security AL26-026](https://cyber.gc.ca/en/alerts-advisories/al26-026-critical-vulnerabilities-impacting-php-cve-2026-109618-cve-2026-109619). Paket distro dengan nomor versi lebih rendah hanya boleh dipakai bila changelog vendor secara eksplisit menyatakan backport perbaikan kedua CVE tersebut. Image Docker memakai `php:8.4.27-fpm-trixie`, dan `setup.sh` memberi peringatan bila PHP lokal lebih lama dari rilis perbaikan.
- **`session.upload_progress` wajib tetap nonaktif.** Image Docker menyetel `session.upload_progress.enabled = 0` sebagai mitigasi resmi PHP Security Team untuk CVE-2026-115560, yang **belum** diperbaiki rilis 21 Oktober 2026; sumber: [Canadian Centre for Cyber Security AL26-026, Update 1](https://cyber.gc.ca/en/alerts-advisories/al26-026-critical-vulnerabilities-impacting-php-cve-2026-109618-cve-2026-109619). Jangan hapus pengaturan ini walau fiturnya tidak dipakai aplikasi. Setelah PHP merilis patch untuk CVE tersebut, naikkan image ke rilis itu terlebih dahulu. Server tanpa image ini perlu menyetel nilai yang sama di `php.ini`.

Aset frontend ditulis manual dan langsung dipakai layout (misalnya `public/js/app.js` dan `public/css/app.css`); tidak ada proses build frontend, sehingga Node.js/npm tidak diperlukan. Toolchain Laravel Mix lama (`package.json`, `webpack.mix.js`, `resources/js`, `resources/sass`) sudah dihapus karena tidak dipakai, dan menjalankannya dulu justru menimpa kedua file tersebut.

### Dependency dan versi

| File | Isi |
| --- | --- |
| `composer.json` / `composer.lock` | Dependency PHP. Semua versi ditulis **exact** (tanpa `^`/`~`), `minimum-stability` = `stable`, dan `config.platform.php` = `8.4.27` agar resolusi selalu untuk PHP 8.4 dengan baseline yang sudah dipatch |

`composer audit --locked` bersih tanpa pengecualian apa pun (tidak ada lagi `config.policy.advisories.ignore`) dan tidak ada package yang berstatus abandoned. Jalankan `composer audit` setiap kali dependency diubah.

#### Catatan upgrade Laravel 8 → 13 (Oktober 2026)

- **Form Blade** memakai `spatie/laravel-html` (`html()->...`, selalu di dalam `{{ }}`), menggantikan `laravelcollective/html` yang abandoned. `app/Support/Html/Html.php` menjaga markup tetap sama seperti sebelumnya: tanpa `id` otomatis, ukuran default textarea, `accept-charset`, dan isi textarea di-escape. **Jangan** memanggil `->value()` pada textarea untuk data pengguna, karena spatie memasukkannya sebagai HTML mentah; gunakan `html()->textarea($name, $value)`.
- **UUID** model memakai trait lokal `App\Models\Concerns\Uuids` (pengganti `emadadly/laravel-uuid`). `Model::uuid($id)` hanya menerima UUID valid dan selain itu melempar `ModelNotFoundException` (404); guard registrasi bergantung pada perilaku ini.
- **Menu aktif** memakai `App\Support\ActiveState` lewat facade `Active` (pengganti `pyaesone17/active-state`), dengan `config/active.php` yang sama.
- **Email** memakai Symfony Mailer (`SmtpProbe` tidak lagi memakai SwiftMailer). **Carbon 3**: `diffIn*()` mengembalikan float bertanda, jadi helper yang butuh bilangan bulat memakai `(int) ...->diffInX($date, true)`.
- **Debugbar 4** memakai namespace `Fruitcake\LaravelDebugbar` dan hanya didaftarkan lewat package auto-discovery (tidak lagi di `config/app.php`), sehingga tidak ada di image Docker (termasuk container lokal dari `./build.sh`); gunakan `./setup.sh` + `./run.sh` bila butuh Debugbar.
- **PDF (dompdf 3)**: `enable_remote` nonaktif dan `data://` diizinkan di `config/dompdf.php`. Gambar sertifikat harus tetap berupa base64 atau file lokal. Eksekusi PHP di template PDF juga nonaktif: `enable_php => false` di config, dan ketiga pembuatan PDF di controller (sertifikat peserta, pratinjau admin, uji coba) memanggil `setOptions()` dengan `isPhpEnabled => false`. `setOptions()` memakai default dompdf, bukan `config/dompdf.php`, jadi opsi keamanan ini harus tetap ditulis di sana bila opsi baru ditambahkan.
- **Server bawaan PHP (Docker)**: `server.php` menjalankan request dari folder `public/`, sama seperti PHP-FPM dan `php artisan serve`, agar path relatif seperti `img/logo.png` pada sertifikat terbaca.
- **Test di SQLite**: migrasi `create_foreign_keys` melewati penambahan foreign key di SQLite, seperti perilaku Laravel 8–10; database lain tidak terpengaruh.

Composer memasang dependency ke `vendor/` milik project ini saja (mirip `node_modules`). PHP tidak memiliki virtual environment seperti Python; interpreter yang dipakai adalah binary PHP 8.4 yang ditemukan `setup.sh`/`run.sh` (lihat `scripts/common.sh`) dan bisa dipaksa dengan `PINTER_PHP_BIN=/path/ke/php`.

## Menjalankan secara lokal

### Setup sekali

Dari root repository:

```bash
./setup.sh           # cek + install PHP 8.4, Composer, dependency, APP_KEY, storage link
./setup.sh --check   # hanya laporan, tidak mengubah apa pun
./setup.sh --yes     # setujui instalasi paket sistem tanpa prompt
```

`setup.sh` mendukung macOS (Homebrew atau MacPorts) dan Linux (apt untuk Ubuntu, elementary OS dan Debian; dnf untuk Fedora). Pada rilis berbasis Ubuntu yang repositorinya belum memiliki PHP 8.4 (Ubuntu 22.04 dan 24.04, elementary OS 7/8), script menawarkan PPA `ondrej/php`: kunci penandatangannya dicocokkan dengan fingerprint yang ditanam di script dan hanya dipercaya untuk repositori itu (`signed-by`). Instalasi paket sistem selalu meminta konfirmasi dan memakai `sudo` bila diperlukan; jalankan script sebagai user biasa, bukan `sudo ./setup.sh`. Bila Composer belum tersedia, Composer `2.10.3` diunduh ke `.tools/` (di-ignore Git) dan diverifikasi dengan SHA-256 yang ditanam di script. Script tidak pernah menimpa `.env`, tidak membuat ulang `APP_KEY` yang sudah terisi, tidak menjalankan migrasi/seeder, dan tidak mencetak secret.

Sesuaikan `.env` (dibuat dari `.env.example` bila belum ada):

```dotenv
APP_NAME="PINTER SMKPO"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pinter_smkpo
DB_USERNAME=pinter_smkpo
DB_PASSWORD=isi_password_database_lokal
SESSION_SECURE_COOKIE=false
CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

`SESSION_SECURE_COOKIE=false` diperlukan untuk pengembangan melalui HTTP; `.env.example` mengaktifkan secure cookie. Gunakan `true` pada HTTPS. `MAIL_MAILER=log` hanya mengalihkan email; OTP yang dikirim melalui gateway tetap membutuhkan konfigurasi layanan terkait.

Migrasi database **tidak** dijalankan otomatis oleh `setup.sh`, `run.sh`, maupun `build.sh`. Setiap kali ada file baru di `database/migrations` (misalnya setelah `git pull`), jalankan:

```bash
./migrate.sh            # PHP lokal: tampilkan migrasi pending + SQL-nya, minta konfirmasi, lalu migrate
./migrate.sh --status   # hanya cek, tidak mengubah apa pun
./migrate.sh --docker   # jalankan di container app (setelah ./build.sh)
./migrate.sh --yes      # tanpa prompt konfirmasi (ditolak bila APP_ENV=production)
```

`migrate.sh` hanya menjalankan `php artisan migrate`; perintah destruktif (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`) tidak pernah dipanggil. Database baru (belum ada tabel migrasi) juga ditangani: semua migrasi dianggap pending. Perintah manual yang setara:

```bash
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
php artisan laravolt:indonesia:seed   # opsional: data wilayah, tidak dipakai code aplikasi saat ini
```

Jangan memakai `migrate:fresh`, `migrate:refresh`, atau `migrate:reset` pada database bersama. `--pretend` membantu meninjau SQL tetapi bukan bukti migrasi akan berhasil.

Migrasi `2014_10_12_000000_create_users_table.php` membuat tiga akun bawaan dengan password sama dengan email (`superadmin@pom.go.id`, `admin@pom.go.id`, `peserta@pom.go.id`). Akun tersebut hanya untuk pengembangan; pastikan tidak ada di staging/production atau ganti password-nya. `DatabaseSeeder` kosong; data referensi bisnis dan contoh pelatihan tidak tersedia.

### Kompatibilitas script

Semua script `.sh` (`setup.sh`, `run.sh`, `build.sh`, `stop.sh`, `scripts/common.sh`) diuji di macOS (bash 3.2 bawaan), Ubuntu 22.04/24.04 dan elementary OS 7 (berbasis Ubuntu 22.04). `migrate.sh` (baru) baru diuji di Linux, baik dengan PHP lokal maupun `--docker`; belum di macOS. Jalur instalasi PHP 8.4 (target sejak upgrade Oktober 2026) belum diuji ulang di sistem-sistem tersebut; yang sudah diverifikasi adalah pemeriksaan versi (`is_supported_php`, `is_secure_php`) di PHP 8.3 dan 8.4:

| Kebutuhan | macOS | Ubuntu / elementary OS |
| --- | --- | --- |
| Shell | bash 3.2 bawaan sudah cukup | bash bawaan |
| PHP 8.4 (hanya `setup.sh`/`run.sh`) | Homebrew `php@8.4` atau MacPorts `php84` | 22.04/24.04/elementary: PPA `ondrej/php` (ditawarkan `setup.sh`); Debian 13: repo bawaan |
| Docker (hanya `build.sh`/`stop.sh`) | Docker Desktop atau Colima | `docker.io` + `docker-compose-v2` (opsional `docker-buildx` untuk menghilangkan peringatan Bake), user masuk grup `docker` |
| Docker Compose | v2.20 atau lebih baru | v2.20 atau lebih baru (`docker-compose` v1 tidak didukung) |
| `curl`, `lsof`, `ss`, `wget` | tidak wajib (ada fallback) | tidak wajib (ada fallback) |

Bila bit executable hilang (misalnya setelah menyalin lewat cloud drive), jalankan dengan `bash ./setup.sh` atau pulihkan dengan `chmod +x *.sh scripts/*.sh`. `.gitattributes` memaksa line ending LF untuk `*.sh` agar script tetap berjalan di setiap OS.

### Menjalankan aplikasi

```bash
./run.sh              # php artisan serve di 127.0.0.1, port mengikuti APP_URL (default 8000)
./run.sh --port 8080  # port lain
./run.sh --fresh      # bersihkan cache config/route/view sebelum start
```

Buka URL yang dicetak `run.sh`. Script ini juga memperbaiki symlink `public/storage` bila masih menunjuk ke lokasi lama (misalnya setelah repository dipindah).

### Konfigurasi integrasi

| Integrasi | Konfigurasi |
| --- | --- |
| SIASN, pemeriksaan Pengawas | `SIASN_BASE_URL`, `SIASN_USERNAME`, `SIASN_PASSWORD` |
| WhatsApp/Watzap | `WHATSAPP_TOKEN`, `WATZAP_API_KEY`, `WHATSAPP_DEVICE_ID`. Bila `WATZAP_API_KEY` kosong, API key dan number key dari **Pengaturan → Whatsapp** (lihat [Kredensial env dan Pengaturan](#kredensial-env-dan-pengaturan)) |
| Telegram (hanya non-production, lihat [OTP dan verifikasi](#otp-dan-verifikasi)) | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` |
| reCAPTCHA registrasi | `CAPTCHA_SITEKEY`, `CAPTCHA_SECRET` sesuai domain lingkungan |
| Email (channel OTP/notifikasi, hanya bila 8 komponen SMTP tersedia setelah resolusi env/Pengaturan) | `MAIL_MAILER`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_*` dari env. `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` dari env; bila `MAIL_HOST` kosong, host/port/user/password dari **Pengaturan → App** |
| S3, bila disk dikonfigurasi memakai S3 | Variabel `AWS_*` |
| Redis untuk mirror OTP dan cache aplikasi: OTP (lihat [OTP dan verifikasi](#otp-dan-verifikasi)), cache Pengaturan (lihat [Kredensial env dan Pengaturan](#kredensial-env-dan-pengaturan)), serta statistik dan kartu pelatihan landing page (lihat [Proses bisnis](#proses-bisnis)) | `REDIS_HOST_FROM_URL` (Upstash) atau `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`; client `REDIS_CLIENT=predis` |
| Reverse proxy (IP asli pengunjung) | `TRUSTED_PROXIES` (IP/CIDR dipisah koma). Default: loopback dan jaringan privat (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`); persempit ke IP proxy di produksi. Hanya `X-Forwarded-For` yang dipercaya; port aplikasi wajib hanya bisa diakses lewat proxy |
| Batas pencarian di halaman daftar (per akun per menit) | `RATE_LIMIT_SEARCH_PER_MINUTE` (default 60). Hanya request GET yang membawa kata kunci/filter yang dihitung; membuka halaman atau pindah halaman tanpa filter tidak dihitung |
| Batas akses landing page publik `/` (per IP per menit) | `RATE_LIMIT_LANDING_PER_MINUTE` (default 120). Sengaja longgar karena banyak pengunjung bisa berbagi satu IP kantor; kelebihan request mendapat `429` |
| Batas tombol "Cek" registrasi (per IP per menit) | `RATE_LIMIT_SIASN_LOOKUP_PER_MINUTE`, `RATE_LIMIT_WHATSAPP_CHECK_PER_MINUTE`, `RATE_LIMIT_TELEGRAM_CHECK_PER_MINUTE` (default 10). Naikkan bila banyak peserta mendaftar dari satu jaringan kantor |

Nilai contoh bukan kredensial operasional. Gunakan akun layanan untuk lingkungan pengujian agar validasi OTP/notifikasi tidak mengirim ke pengguna sebenarnya.

### Hak akses Admin dan Super Admin

| Menu | Super Admin | Admin | Peserta |
| --- | --- | --- | --- |
| Pengaturan → App, Pengaturan → Whatsapp, Pengaturan → Batas Upload | Ya | Tidak (menu disembunyikan, URL langsung → 403) | Tidak |
| Pengguna (Manajemen User) | Ya, termasuk melihat, memfilter, dan mengekspor akun Super Admin | Ya, tanpa akun Super Admin di daftar/filter/export; hanya mengelola akun Peserta (lihat `UserRolePolicy`) | Tidak |
| Logs (Log Aktivitas) | Ya, semua log | Ya, kecuali log akun Super Admin dan log "login sebagai" yang dilakukan Super Admin (termasuk lewat pencarian nama). Log Admin lain, Peserta, dan log tanpa akun tetap tampil | Tidak |
| Pemantauan, Master, Informasi SMKPO | Ya | Ya | Tidak |

Pemeriksaan dilakukan di server (`isSuperAdmin()` di `SettingController`); menu hanya mengikuti. Filter Log Aktivitas memakai role akun **saat ini** (tabel log tidak menyimpan role saat aksi terjadi): Admin yang dipromosikan menjadi Super Admin ikut tersembunyi beserta log lamanya, dan sebaliknya.

### Kredensial env dan Pengaturan

WatZap dan SMTP bisa diisi lewat environment **atau** lewat Pengaturan (khusus Super Admin). Aturannya, tanpa variabel env baru:

1. **Env terisi → env dipakai.** `WATZAP_API_KEY` atau `MAIL_HOST` yang terisi (setelah trim) selalu menang. Isian di Pengaturan diabaikan, dan halaman Pengaturan menampilkan sumber yang sedang dipakai.
2. **Env kosong → nilai dari Pengaturan (tabel `apps`).**
   - WatZap: API key dan number key selalu sepasang dari sumber yang sama. **Nomor pengirim:** dengan API key dari env, nomor **pertama** di respons `checking_key` untuk key itu; dengan API key dari Pengaturan, nomor yang `key`-nya sama dengan number key tersimpan. Nomor yang sama dipakai untuk kirim OTP, cek nomor saat registrasi, indikator di header, dan status di Pengaturan → Whatsapp. Bila number key tersimpan tidak ada di akun tersebut, WhatsApp dianggap tidak terhubung (tidak jatuh ke nomor pertama), dan Pengaturan → Whatsapp menampilkan "Number key tidak ditemukan pada akun WatZap ini".
   - Mengganti API key di Pengaturan → Whatsapp **wajib** disertai number key baru. Mengganti number key saja (akun sama, nomor lain) boleh.
   - API key dan number key WatZap dari Pengaturan dinormalisasi dengan menghapus whitespace di awal/akhir sebelum dipakai; nilai yang kosong setelah normalisasi dianggap belum dikonfigurasi. Normalisasi ini hanya pada nilai yang dipakai saat runtime dan tidak menulis ulang nilai di database (nilai bersih tersimpan saat Super Admin menyimpan ulang Pengaturan).
   - SMTP: host, port, user, dan password dari Pengaturan → App. `MAIL_MAILER`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_*` tetap dari env, jadi channel email tetap butuh delapan komponen SMTP tersedia setelah resolusi env/Pengaturan.
3. **Terenkripsi.** `password_mail`, `api_key_watzap`, dan `number_key_watzap` disimpan terenkripsi dengan `APP_KEY` (cast `App\Casts\EncryptedOrNull`). Form tidak pernah menampilkan nilainya kembali; mengosongkan field saat menyimpan berarti tidak diubah. Saat dibaca ada tiga kemungkinan: (a) dekripsi berhasil → nilai dipakai; (b) nilainya ciphertext Laravel yang tidak bisa didekripsi (mis. `APP_KEY` berganti) → dianggap kosong, bukan error; (c) nilainya bukan ciphertext (plaintext lama yang belum dimigrasi, atau diisi langsung lewat SQL/tinker) → **tetap dipakai apa adanya** agar OTP tidak berhenti (untuk WatZap tetap melalui normalisasi whitespace di atas), dicatat di log (nama kolom saja), dan halaman Pengaturan menampilkan peringatan. Plaintext tidak dienkripsi ulang saat dibaca; enkripsi terjadi lewat migration atau saat Super Admin menyimpan ulang isian tersebut.
4. **Cache Redis.** Nilai dari database disalin ke Redis yang sama dengan OTP (Upstash → lokal), seluruh isinya terenkripsi, TTL 60 menit, key `...:settings:{apps|watzap_number_key}:v1`. Menyimpan Pengaturan menghapus key itu di **semua** Redis yang terkonfigurasi, sehingga nilai baru langsung berlaku; bila penghapusan gagal, Super Admin mendapat peringatan dan nilai lama bertahan paling lama 60 menit. Redis mati atau isi cache rusak → dibaca langsung dari database. Perubahan langsung di database (SQL/tinker) baru berlaku setelah TTL habis.

Hanya kekosongan env yang memicu fallback. Respons gagal dari gateway/SMTP **tidak** memicu pindah sumber, agar OTP tidak terkirim dua kali.

### Batas upload

**Pengaturan → Batas Upload** (`setting/upload/index`, khusus Super Admin) berisi satu **ukuran maksimum global** (MB) dan **tipe file yang diizinkan**, dipilih dari daftar tetap di `config/upload.php` (gambar jpg/png/gif/webp; dokumen pdf, doc/docx, xls/xlsx, ppt/pptx; video mp4/mkv/avi/mov/webm/ogg). Tipe yang dapat berisi kode (php, html, svg, js, exe, dan sebagainya) tidak ada di daftar sehingga tidak pernah bisa diizinkan. Nilai disimpan di `apps.upload_max_size_mb` dan `apps.upload_allowed_types`; selama belum disimpan, berlaku default 50 MB dan semua tipe pada daftar, sehingga perilaku upload tidak berubah setelah migrasi. Setiap perubahan tercatat di Log Aktivitas (ukuran lama → baru, tipe yang ditambah/dihapus).

Pengaturan berlaku untuk **semua upload** dengan pola "batas global + fungsi tetap per upload" (`Services/Upload/UploadPolicy`):

- Tipe efektif = tipe sesuai fungsi upload **dan** dicentang di pengaturan global. Contoh: logo tetap hanya png/jpg; bila jpg dimatikan, logo hanya menerima png.
- Ukuran efektif = terkecil dari batas bawaan upload itu, ukuran maksimum global, dan batas PHP server (`upload_max_filesize`/`post_max_size`, atau `UPLOAD_SERVER_LIMIT_MB` bila diisi).
- Upload yang sebelumnya tanpa batas (Informasi SMKPO, bank soal) mengikuti batas global.
- Pengaturan yang membuat suatu upload tidak punya tipe tersisa (misalnya mematikan pdf, padahal surat tugas registrasi wajib pdf) ditolak dengan pesan yang menyebut upload tersebut.
- Ukuran maksimum tidak bisa melebihi batas PHP server; halaman pengaturan menampilkan batas tersebut dan tabel batas efektif per upload.

| Upload | Tipe sesuai fungsi | Batas bawaan |
| --- | --- | --- |
| Informasi SMKPO | jpg, png, gif, pdf, doc/docx, xls/xlsx, ppt/pptx, mp4, webm, ogg, mov, avi | global |
| Materi pelatihan | video: mp4/mkv/avi; pdf; ppt/pptx; doc/docx | 50.000 KB |
| Gambar pelatihan / submateri | jpg, png | 300 KB |
| Background / tanda tangan sertifikat | jpg, png | 5 MB / 512 KB |
| Upload bank soal | xlsx | global |
| Logo aplikasi / buku manual | png, jpg / pdf | 500 KB / 2 MB |
| Lampiran tiket | jpg, png, pdf | 5 MB |
| Surat tugas registrasi | pdf | 2 MB |
| Foto profil | jpg, png | 300 KB |

Validasi berjalan di server (`App\Rules\AllowedUpload`, dipakai semua upload; pengecekan lama `magicBytes()` tidak dipakai lagi) dan di browser (`public/js/upload-limit.js` membaca atribut `data-upload-*` pada input file, Dropzone Informasi SMKPO memakai nilai yang sama). Setiap form upload menampilkan format dan ukuran maksimum yang berlaku. Urutan pemeriksaan dan pesannya (nilai diambil dari pengaturan):

| Pemeriksaan | Pesan |
| --- | --- |
| Ekstensi termasuk format yang diizinkan upload tersebut | "Format file .heic tidak didukung. Format yang diizinkan: jpg, jpeg, png." |
| Ukuran dalam batas efektif | "Ukuran file 7,2 MB melebihi batas 5 MB. Silakan perkecil file." |
| Isi file (tanda tangan) cocok dengan **salah satu** format yang diizinkan, tidak harus sama dengan ekstensinya; mis. PNG bernama `.jpg` diterima bila jpg dan png diizinkan. JPEG JFIF maupun EXIF (foto HP) diterima | "File foto.jpg tidak dapat dibaca sebagai gambar yang valid (jpg, jpeg, png). Pastikan file tidak rusak, lalu coba lagi." |
| Tidak berisi tag `<?php` (tiket dan surat tugas juga tetap melalui pemindaian kata kunci script) | "File ditolak karena berisi konten yang tidak diizinkan." |

**Batas web server tidak dapat dideteksi aplikasi.** Nginx (`client_max_body_size`, default 1 MB bila tidak diatur) atau Apache dapat menolak file sebelum request sampai ke PHP. Karena itu pesan ukuran file selalu eksplisit: browser menolak file di atas batas efektif sebelum dikirim; request di atas `post_max_size` mendapat halaman/JSON `413` berisi batas server; Dropzone menampilkan pesan yang sama untuk respons `413` dari web server. Bila file di bawah batas tetap gagal dengan "Request Entity Too Large", pengelola server perlu menyamakan batas web server dengan batas PHP (64 MB di image Docker).

## Privasi dan data pribadi

Mengacu pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Pengendali data: Direktorat Pengawasan Peredaran Pangan Olahan BPOM.

| Bagian | Perilaku | Kode |
| --- | --- | --- |
| Syarat & Ketentuan, Kebijakan Privasi | Halaman publik `/syarat-ketentuan` dan `/kebijakan-privasi` (tanpa login), ditautkan dari form registrasi dan footer. Teks berupa file Blade; nomor versi dan tanggal berlaku di `config/privacy.php` | `resources/views/legal`, `LegalController` |
| Persetujuan | Registrasi wajib mencentang persetujuan (`terms` = `accepted`). Versi berlaku disimpan di `users.terms_version`/`terms_accepted_at`, riwayatnya (versi, waktu, IP, browser) di `user_consents` | `Services/Privacy/TermsConsent` |
| Persetujuan ulang | Bila `terms_version` akun berbeda dari versi berlaku (termasuk akun lama), **semua role** diarahkan ke `/persetujuan-syarat-ketentuan` setelah login dan tidak bisa membuka halaman lain sebelum menyetujui. Saat admin "login sebagai" user, persetujuan tidak dapat diberikan atas nama user | `Middleware/AuthSession` |
| Notifikasi cookie | Banner informatif (tanpa opt-in) di layout `auth`, `app`, dan `course`: aplikasi hanya memakai cookie esensial (sesi, CSRF) dan cookie Google reCAPTCHA. Pilihan "Mengerti" disimpan di `localStorage` | `partials/cookie_notice.blade.php` |
| Retensi | Data disimpan selama user terdaftar, termasuk status `Tidak Aktif`. **Hapus** di Manajemen User = **Hapus + Anonimkan**: baris akun tetap ada (status `Dihapus`, tidak bisa login maupun diaktifkan lagi, tidak tampil di daftar/export kecuali difilter), data pribadi dikosongkan (email diganti `deleted-<id>@invalid.local`, sehingga email/NIK/No WA bisa didaftarkan ulang), surat tugas, foto profil, lampiran tiket, tiket, sertifikat/keikutsertaan pelatihan, dan OTP aktif dihapus; log aktivitas tetap ada dengan IP/browser dikosongkan, dan nama akun pada subject log admin versi lama (5 pola persis, misalnya "Mengubah data pengguna <nama>") diganti ID akun, atau `[nama dihapus]` bila ada akun lain bernama sama. Komentar dan like pelatihan tetap ada dan tampil atas nama "Pengguna terhapus". Batal registrasi dan registrasi kedaluwarsa (belum pernah aktif) tetap **hard-delete**. Akun Admin/Super Admin tidak dapat dihapus dan hanya dapat dinonaktifkan oleh Super Admin. User tidak dapat menghapus maupun menonaktifkan akunnya sendiri. File yang gagal dihapus dari storage dicatat ke log aplikasi (path saja) untuk dibersihkan manual | `Services/Privacy/UserDataEraser`, `ManagementController` |
| Hak akses Manajemen User | Satu kebijakan terpusat: hanya Super Admin yang mengelola akun Admin/Super Admin dan memberi role Admin/Super Admin; Admin hanya mengelola dan melihat detail akun Peserta (termasuk lewat URL langsung → 403); tidak ada yang bisa mengubah role akunnya sendiri; Super Admin aktif terakhir tidak bisa diturunkan atau dinonaktifkan; role divalidasi terhadap tabel `roles`; "login sebagai" hanya ke akun Peserta. Tombol yang tidak diizinkan disembunyikan, tetapi server tetap memeriksa | `Support/UserRolePolicy`, `ManagementController` |
| Log aktivitas | Selama "login sebagai", log mencatat admin pelaku di `log_activities.admin_id` dan halaman Log Aktivitas menampilkan "Admin X sebagai Peserta Y". Mulai/selesai "login sebagai", perubahan role (lama → baru), nonaktif/aktif, verifikasi, dan hapus dicatat dengan ID akun target (tanpa nama/email). URL di log disimpan tanpa query string | `addToLog()`, `SettingController::log` |
| Registrasi kedaluwarsa | Registrasi `Pengajuan` yang lebih dari 30 hari dihapus **tanpa cron**: dipicu oleh landing page, halaman login, dan registrasi paling banyak sekali sehari (`Cache::add`) dan dijalankan setelah response terkirim, maksimal 50 registrasi per pemicu (sisa backlog dilanjutkan pemicu berikutnya). Registrasi kedaluwarsa juga dihapus saat dilanjutkan (sesi, login, lupa password) atau saat data yang sama didaftarkan ulang | `Services/Privacy/PendingRegistrationPurger` |
| Log kunjungan | Tabel `visits` tidak lagi menyimpan isi request maupun header (password, OTP, NIK, cookie sesi); data lama dikosongkan oleh migrasi. Baris `visits` tidak terhubung ke user (`visitor_id` selalu kosong), sehingga tidak dihapus per user; sebagai gantinya IP dan user agent dikosongkan setelah lebih dari 30 hari (`privacy.visit_log_retention_days`) oleh pembersihan harian yang sama, maksimal 1000 baris per pemicu. Statistik kunjungan (jumlah baris) tidak berubah | `AppServiceProvider`, `Services/Privacy/VisitLogAnonymizer` |
| Query database | Filter pencarian di daftar user, master data, monitoring, tiket, katalog, dan dashboard memakai parameter binding, tidak lagi menyambung input ke SQL | `ManagementController`, `MasterDataController`, `MonitoringController`, `MonitoringUlasanController`, `TicketController`, `CourseController`, `MyCourseController`, `HomeController` |
| Aksi yang mengubah data | Route `Route::any('.../{action}')` menolak GET (405) untuk aksi yang mengubah data, sehingga selalu dilindungi CSRF: Manajemen User, master data, sharing dokumen, pengaturan aplikasi/WatZap, tiket, like/komentar pelatihan, simpan jawaban/survei, hapus monitoring, dan update profil/password. Alur belajar yang memang memakai link GET (`course/add`, `mycourse/start`, `mycourse/process` dengan langkah `next_learn` dan `from_learn_to_post`, serta `mycourse/not_pass`; `mycourse/finished` hanya menampilkan halaman) tidak diubah | `Controller::requirePost()` |
| File sharing | Route `file-sharing-pinter-smpko/*` memakai `auth-session`, sehingga ikut pemeriksaan status akun dan persetujuan S&K | `routes/web.php` |
| Cookie sesi | `http_only` aktif; gunakan `SESSION_SECURE_COOKIE=true` di HTTPS | `config/session.php` |

Mengubah isi teks S&K atau Kebijakan Privasi **wajib** disertai kenaikan `privacy.terms.version`, karena hanya kenaikan versi yang memicu persetujuan ulang. Permintaan akses, perbaikan, atau penghapusan data pribadi diajukan pengguna melalui menu Tiket.

### Residual risk yang diterima

Hasil audit akhir (IT Auditor, Oktober 2026) mencatat risiko berikut sebagai **diterima**, bukan bug yang terlewat:

1. Isi komentar dan like pelatihan milik akun yang dihapus tetap ada (keputusan pemilik produk). Penulisnya tampil sebagai "Pengguna terhapus", tetapi isi komentar bisa saja memuat data pribadi yang ditulis sendiri oleh pengguna.
2. Penggantian nama pada subject log admin versi lama hanya mencocokkan nama akun **saat dihapus**. Log yang memakai nama sebelum nama akun diubah tidak ikut dibersihkan.
3. Langkah alur belajar berbasis link GET (`course/add`, `mycourse/start`, `mycourse/process` dengan langkah `next_learn` dan `from_learn_to_post`, serta `mycourse/not_pass`; `mycourse/finished` hanya menampilkan halaman) tidak dibatasi POST. Dampak terburuknya peserta mendaftar atau maju tahap di pelatihannya sendiri, tanpa kebocoran data.
4. Pengecekan "Super Admin aktif terakhir" tidak memakai locking. Dua Super Admin yang saling menurunkan pada saat yang sama secara teori bisa lolos; kemungkinannya sangat kecil.

## OTP dan verifikasi

Kode OTP dipakai untuk verifikasi nomor HP saat registrasi, verifikasi email, reset password, dan ganti nomor HP di profil.

**Penyimpanan.** Kode tidak pernah disimpan dalam bentuk asli. Database hanya menyimpan `HMAC-SHA256(purpose|user_id|kode)` di `users.otp_hash`, bersama `otp_purpose`, `otp_expires_at` (5 menit), dan `otp_attempts` (maksimal 5 kali salah, lalu kode hangus). Kode bersifat sekali pakai. Kode baru menggantikan kode lama, dan kode untuk satu purpose tidak berlaku untuk purpose lain. Database adalah sumber kebenaran.

**Redis (mirror best-effort).** Jika Redis tersedia, hash yang sama juga disalin ke Redis dengan TTL 5 menit. Urutan koneksi: `REDIS_HOST_FROM_URL` (Upstash), lalu Redis lokal (`REDIS_HOST` + `REDIS_PORT`). Key-nya berformat `...:otp:{purpose}:{user_id}` dan tidak memuat PII. Verifikasi selalu membaca Redis lebih dulu. Verifikasi jatuh ke database bila Redis tidak dikonfigurasi atau tidak terhubung, bila key tidak ada, atau bila isinya tidak lagi sama dengan database. Kegagalan Redis, baik saat menulis, membaca, maupun menghapus, hanya dicatat di log. Kegagalan itu tidak menggagalkan penerbitan maupun verifikasi kode. Setelah kode dipakai atau hangus, aplikasi mencoba menghapus salinannya di Redis.

**Verifikasi atomik.** Hasil akhir selalu ditentukan oleh database. Kode dianggap benar hanya bila satu `UPDATE` bersyarat (hash, purpose, belum kedaluwarsa, percobaan < 5) berhasil menghapusnya dari database. Setiap kode salah menaikkan `otp_attempts` dengan increment atomik. Akibatnya, dari dua submit bersamaan hanya satu yang berhasil. Salinan Redis yang basi atau kode yang sudah kedaluwarsa juga tidak pernah diterima.

**Registrasi dua langkah (WA → Email → Aktif).** Langkah email (`register/verify_email`, termasuk kirim ulang kode dan ubah email) hanya terbuka setelah nomor WhatsApp terverifikasi (`phone_number_verified_at` terisi). Akun tidak pernah menjadi `Aktif` tanpa verifikasi WhatsApp, termasuk saat layanan email mati. Bila email tidak tersedia atau gagal terkirim, langkah email dilewati dan akun langsung `Aktif`. Peserta yang kembali (session masih ada atau login pemulihan) diarahkan ke langkah yang belum selesai. Ganti nomor saat registrasi mengosongkan status nomor terverifikasi, sehingga langkah email tertutup lagi sampai OTP nomor baru benar. Tombol **Ubah Email** (`register/change_email`) hanya tersedia untuk **Pelaku Usaha**. Email Pengawas berasal dari SIASN dan tidak dapat diubah (404). Email baru wajib unik dan melewati reCAPTCHA serta cooldown kirim ulang. Kode yang dikirim ke email lama hangus.

**Opsi email di reset password.** Di `password/confirm_otp`, opsi "Kirim Kode ke Email" tampil hanya berdasarkan tersedianya channel email, bukan berdasarkan akun di balik nomor, dan tanpa menampilkan alamat email. Halamannya identik untuk nomor terdaftar maupun tidak, sehingga tidak bisa dipakai untuk menebak nomor mana yang terdaftar. Syarat akun (`Aktif` + email terverifikasi) diperiksa di server oleh `password/send_otp_email`, dengan jawaban generik yang sama.

**Pendaftaran yang belum selesai.** Bila registrasi ditolak karena email, No WA, atau NIK sudah dipakai pendaftaran berstatus `Pengajuan`, halaman Daftar menampilkan petunjuk untuk Login (melanjutkan verifikasi) atau Lupa Password. Login dengan akun `Pengajuan` tidak membuat user masuk, tetapi melanjutkan langkah verifikasi yang belum selesai. Lupa password juga berlaku untuk akun `Pengajuan`: kode reset dikirim ke No WA pendaftaran, dan setelah password baru disimpan user diarahkan ke langkah verifikasi yang belum selesai, tanpa login dan dengan status tetap `Pengajuan`. Akun berstatus lain (misalnya `Tidak Aktif`) tidak menerima kode reset; responsnya tetap generik.

**Pesan gagal di reset password.** `password/update_otp` membedakan kode salah, kode kedaluwarsa (lewat 5 menit sejak permintaan), dan kode salah terlalu banyak kali, masing-masing dengan arahan langkah berikutnya. Penentuannya hanya dari session yang ditulis `password/send_otp` dan `password/send_otp_email` dengan cara yang sama untuk setiap nomor (waktu permintaan dan jumlah percobaan salah), bukan dari akun atau kode yang tersimpan. Karena itu nomor terdaftar dan tidak terdaftar tetap mendapat pesan yang sama. Batas sebenarnya tetap ditegakkan oleh database.

**Channel pengiriman.** Dipilih fail-safe oleh `getOtpChannel()` (`app/Helpers/Other.php`):

| `APP_ENV` | Channel |
| --- | --- |
| `production` | WhatsApp - Telegram tidak pernah dipakai, walau `TELEGRAM_*` terisi |
| `local`, `development`, `staging`, `testing` dengan `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` terisi | Telegram |
| non-production tanpa kredensial Telegram | ditolak dengan pesan "Channel pengiriman OTP belum dikonfigurasi" - tidak jatuh ke WhatsApp |
| nilai lain (mis. `prod`) | diperlakukan sebagai production |

Telegram hanya untuk lingkungan non-production: di production OTP tidak akan pernah masuk ke grup Telegram apa pun isinya `TELEGRAM_*`. Semua nilai dibaca lewat `config()`, aman terhadap `php artisan config:cache`. Email dipakai hanya bila mailer `smtp`, delapan komponen SMTP tersedia setelah resolusi env/Pengaturan (`MAIL_MAILER`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_*` dari env; bila `MAIL_HOST` kosong, host/port/username/password dari Pengaturan → App), dan SMTP check berhasil (di-cache 5 menit) - mailer `log`/`array` tidak pernah dihitung tersedia karena akan menulis kode OTP ke file log. Email dipakai untuk langkah verifikasi email saat registrasi, pengingat verifikasi email user lama, notifikasi ganti nomor, dan opsi kirim kode reset password ke email yang sudah terverifikasi.

**Pembatasan.** Maksimal 5 kirim/jam per peserta/nomor dan 30/jam per IP, 10 verifikasi/menit per IP, cooldown kirim ulang 60 detik per user+purpose di server, dan 5 kali salah per kode. Limit per IP juga berlaku untuk submit form registrasi; naikkan menjelang event registrasi massal dari satu jaringan kantor.

**Template pesan.** Satu sumber di `resources/lang/id/otp.php` lewat `app/Services/Otp/OtpMessage.php`: WhatsApp boleh *tebal*, Telegram dan SMS tanpa penanda (SMS maksimal 160 karakter), subject email tanpa kode.

**Queue.** OTP reset password dan notifikasi tanpa kode dikirim lewat job `SendOtpMessage` (payload terenkripsi, tabel `jobs`/`failed_jobs` tidak pernah memuat kode OTP). Dengan `QUEUE_CONNECTION=sync` (default) job berjalan inline; `database`/`redis` membutuhkan worker `php artisan queue:work`. OTP registrasi dan ganti nomor tetap synchronous agar user langsung tahu bila kode gagal terkirim.

### Konfigurasi OTP

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `OTP_HMAC_KEY` | `APP_KEY` | Kunci HMAC penyimpanan kode. Isi nilai acak (mis. `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`); mengganti kunci menghanguskan OTP yang sedang aktif |
| `OTP_TTL_SECONDS` | `300` | Masa berlaku kode |
| `OTP_MAX_ATTEMPTS` | `5` | Batas salah sebelum kode hangus |
| `OTP_RESEND_COOLDOWN_SECONDS` | `60` | Jeda minimal kirim ulang per user+purpose |
| `HTTP_CONNECT_TIMEOUT`, `HTTP_TIMEOUT` | `10`, `30` | Timeout panggilan API eksternal (detik) |
| `RATE_LIMIT_OTP_SEND_PER_HOUR` | `5` | Batas kirim OTP per peserta/nomor per jam |
| `RATE_LIMIT_OTP_SEND_PER_HOUR_PER_IP` | `30` | Batas kirim OTP per IP per jam (termasuk submit registrasi) |
| `RATE_LIMIT_OTP_VERIFY_PER_MINUTE` | `10` | Batas verifikasi per IP per menit |
| `REDIS_CLIENT` | `predis` | Client Redis untuk semua koneksi |
| `REDIS_HOST_FROM_URL` | kosong | URL Upstash (`tls://...`; `rediss://` dinormalisasi otomatis). Terisi = dicoba lebih dulu |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | kosong, `6379`, kosong | Redis lokal untuk OTP. Hanya dipakai bila **host dan port** terisi. `REDIS_HOST` kosong berarti Redis lokal tidak dipakai untuk OTP. Password boleh kosong bila Redis memang tanpa autentikasi. Tulis password polos atau dalam kutip, tanpa komentar inline |
| `MAIL_*` (8 komponen SMTP) | lihat `.env.example` | `MAIL_MAILER=smtp` dan kedelapan komponen wajib tersedia setelah resolusi env/Pengaturan agar channel email aktif. `MAIL_MAILER`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` selalu dari env; `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` dari env, atau dari Pengaturan → App bila `MAIL_HOST` kosong. Bila ada yang kosong, channel email nonaktif dan langkah email di registrasi dilewati |
| `QUEUE_CONNECTION` | `sync` | `database`/`redis` untuk pengiriman asinkron (butuh worker) |
| `APP_NAME` | `PINTeR SMKPO` | Tampil di pesan OTP/email; pakai nama yang mudah dibaca (jangan `pinter_smkpo_app`) |

Nilai kosong pada variabel `OTP_*`, `HTTP_*`, dan `RATE_LIMIT_*` jatuh ke default (bukan `0` atau string kosong). Untuk Redis dan email, nilai kosong **tidak** jatuh ke default; ikuti aturan pada barisnya masing-masing.

## Docker

| File | Fungsi |
| --- | --- |
| `Dockerfile` | Image aplikasi `php:8.4.27-fpm-trixie` (dengan update keamanan Debian saat build) + Composer `2.10.3`, dependency produksi dari `composer.lock` (tanpa paket dev), server bawaan PHP dengan router `server.php`. Juga dipakai workflow `build_stg_image.yml`. `server.php` menjalankan request dari folder `public/`, sama seperti PHP-FPM, sehingga path relatif (logo dan stempel sertifikat) terbaca benar |
| `docker-compose.yml` | Service `app` (image tersebut: port di `127.0.0.1`, `.env` read-only, `storage/` host di-bind mount) dan service `redis` (`redis:8.10.2-alpine`) |
| `build.sh` / `stop.sh` | Pembungkus `docker compose` untuk start dan stop |

```bash
./build.sh                # build image + start container, menunggu sampai HTTP siap
./build.sh --no-cache     # rebuild semua layer
./build.sh --logs         # ikuti log setelah start
./build.sh --yes          # hapus otomatis container bernama pinter-smkpo-* dari luar project ini
./stop.sh                 # stop dan hapus container app + redis (image dan data Redis disimpan)
./stop.sh --remove-image  # sekaligus hapus image pinter-smkpo:local dan redis
```

`./build.sh` aman dijalankan ulang saat stack sudah berjalan: image di-build dulu (container lama tetap melayani bila build gagal), lalu container `app` selalu dibuat ulang agar perubahan code dan `.env` terbaca, sedangkan Redis hanya di-restart bila konfigurasinya berubah. Bila port app (dari `APP_URL`) dipakai proses lain seperti `./run.sh`, script berhenti dengan pesan yang menyebutkan pemakainya; bila port Redis terpakai, Redis dipindah ke port kosong berikutnya. Image lama dari build sebelumnya milik project ini dibersihkan otomatis.

Prinsip penyimpanan dan secret:

- **Upload tetap di host.** Isi `storage/` tidak pernah masuk ke image (`.dockerignore`), tetapi folder `storage/` di root project di-bind mount ke `/var/www/html/storage`. File yang di-upload lewat aplikasi di container langsung muncul di host, dan file yang sudah ada di host langsung dapat dibaca/diunduh. Menghentikan atau membangun ulang container tidak menghapus upload. Image membawa symlink relatif `public/storage -> ../storage/app/public`, jadi `storage:link` tidak perlu dijalankan ulang.
- **Container berjalan sebagai user host** (`HOST_UID`/`HOST_GID` diisi `build.sh`), sehingga file baru di `storage/` tetap bisa diedit atau dihapus dari host tanpa `sudo`.
- **Secret tidak masuk ke image.** `.env` di-mount read-only saat runtime; tidak ada build argument berisi secret dan nilai `.env` tidak terlihat lewat `docker inspect`.
- **Hanya dapat diakses lokal.** Port dipublikasikan di `127.0.0.1` dan mengikuti port pada `APP_URL`.
- Bila `DB_HOST` di `.env` adalah `localhost`/`127.0.0.1`, `build.sh` mengarahkan container ke `host.docker.internal`, karena di dalam container `localhost` adalah container itu sendiri. Di Linux, PostgreSQL lokal harus menerima koneksi dari bridge Docker (`listen_addresses` dan `pg_hba.conf`), bukan hanya dari `127.0.0.1`.

Service `redis` dipakai aplikasi untuk **penyimpanan dan pembacaan OTP** (lihat [OTP dan verifikasi](#otp-dan-verifikasi)), serta untuk **cache Pengaturan** dan **cache statistik/kartu pelatihan landing page** ketika Redis lokal yang dipilih. Kegagalan Redis tidak membuat landing page gagal: statistik dibaca dari database lalu disimpan sementara di cache lokal (lihat [Proses bisnis](#proses-bisnis)). `REDIS_PASSWORD` dibaca dari `.env` yang sama saat container start, ditulis ke file konfigurasi `600` di dalam container, dan tidak muncul di `docker inspect` maupun argumen proses. Password bersifat opsional: bila `REDIS_PASSWORD` kosong, Redis jalan tanpa autentikasi dan memberi peringatan di log. **Format nilai `REDIS_PASSWORD`:** tulis polos atau dalam tanda kutip (`REDIS_PASSWORD="s3cr3t pass"`); parser container membaca baris apa adanya, jadi hindari komentar inline (`#...`), `export`, dan interpolasi `${...}`. Client Redis aplikasi adalah `predis` (`REDIS_CLIENT=predis`, sudah ada di `composer.lock`). Dari container aplikasi, Redis dapat dijangkau dengan `REDIS_HOST=redis` dan `REDIS_PORT=6379`; dari host melalui `127.0.0.1:6379` (ubah dengan `FORWARD_REDIS_PORT`). Data tersimpan di volume `pinter-smkpo_redis-data` dan tidak terhapus oleh `./stop.sh`.

Batas upload PHP di image adalah 64 MB (`upload_max_filesize`/`post_max_size`), mengikuti validasi terbesar di aplikasi (konten 50.000 KB). Ukuran maksimum di [Batas upload](#batas-upload) tidak bisa melebihi angka ini. Server bawaan PHP cocok untuk pengembangan dan validasi; produksi tetap membutuhkan web server yang sesuai seperti Nginx + PHP-FPM.

```bash
docker compose logs --tail 100 app
./migrate.sh --docker --status   # cek migrasi di container (./migrate.sh --docker untuk menjalankannya)
```

## Validasi

### Pemeriksaan teknis

Setelah dependency dan environment pengujian tersedia:

```bash
composer validate --no-check-publish
composer check-platform-reqs
php artisan route:list
php artisan migrate:status
php artisan test
composer audit
docker compose config --quiet
```

Hasil verifikasi upgrade Laravel 13 + PHP 8.4.27 (Oktober 2026):

- Suite PHPUnit lulus di PHP 8.4.27 (SQLite, integrasi eksternal di-stub), dan `composer audit` bersih.
- Di luar suite: image produksi diuji ke PostgreSQL 17 (seluruh migrasi, login, dashboard admin, halaman admin, export Excel), SMTP ke Mailpit, serta Redis lokal dan Redis TLS (`rediss://`).
- Belum diuji: environment staging, pengiriman nyata WhatsApp/Telegram/Upstash, dan alur submit pembelajaran.
- Materi dan batas upload (November 2026): suite PHPUnit (SQLite) lulus dan kedua migrasi baru diuji ke PostgreSQL 17 (termasuk pengisian `is_done` dari `is_view`). Belum diuji: Office Online viewer dengan URL bertanda tangan, perilaku JavaScript player/countdown di browser nyata, dan batas web server staging/production.

Gunakan `.env.testing` dengan database pengujian terpisah dan `APP_KEY` yang valid. `phpunit.xml` belum menetapkan koneksi database pengujian sehingga jangan menjalankan tes dengan asumsi database otomatis terisolasi.

Cakupan tes saat ini:

| Area | Tes |
| --- | --- |
| Penerbitan, verifikasi, expiry, batas percobaan, dan konsumsi atomik OTP | `Feature/OtpServiceTest` |
| Mirror Redis, fallback ke database, dan urutan koneksi Upstash → lokal | `Feature/OtpRedisStoreTest` |
| Alur registrasi, kirim ulang, ganti nomor, dan reset password | `Feature/OtpFlowTest`, `Feature/OtpHardeningTest` |
| Petunjuk pendaftaran yang belum selesai dan lupa password untuk akun `Pengajuan` | `Feature/RegistrationDuplicateHintTest`, `Feature/PendingRegistrationPasswordResetTest` |
| Registrasi WA → Email → Aktif, ubah email, verifikasi email, dan opsi email reset password | `Feature/EmailVerificationTest`, `Feature/EmailChannelTest` |
| Template pesan per channel dan pengiriman lewat queue | `Feature/OtpMessageTest`, `Feature/SendOtpMessageTest` |
| Ganti nomor HP di profil dan pemutusan sesi setelah reset password | `Feature/ProfilePhoneChangeTest`, `Feature/SessionInvalidationTest` |
| Validasi alamat email penerima OTP (`email:rfc,filter`, CR/LF) | `Feature/EmailAddressRuleTest` |
| Baseline 54 halaman per role (status HTTP dan content type), termasuk export Excel | `Feature/Smoke/PageSmokeTest` |
| Sertifikat PDF (dompdf), storage lokal (flysystem), SMTP probe, menu `Active` | `Feature/Smoke/LibrarySmokeTest` |
| Unduh sertifikat end-to-end dan hak akses (pemilik, Admin, Super Admin: PDF; peserta lain: `403`) | `Feature/Smoke/CertificateDownloadTest` |
| Role dan status akun terkini di setiap request (admin diturunkan, akun dinonaktifkan/dihapus, login sebagai user, admin asli dinonaktifkan saat login sebagai user) | `Feature/SessionAuthorizationTest` |
| Markup dan escaping form (`html()`), old input, CSRF | `Feature/Smoke/FormHtmlTest` |
| Trait UUID (`::uuid()` → 404), helper tanggal (Carbon 3), ringkasan dashboard | `Feature/Smoke/UuidTraitTest`, `Feature/Smoke/DateHelperTest`, `Feature/Smoke/ReportHelperTest` |
| Persetujuan S&K saat registrasi, halaman publik, banner cookie, persetujuan ulang semua role, "login sebagai" tidak mencatat persetujuan | `Feature/TermsConsentTest` |
| Hapus + Anonimkan peserta beserta data pribadinya (log aktivitas tetap dipertahankan), hard-delete registrasi yang belum pernah aktif tanpa menghapus tiket/dokumen yang terkait, registrasi kedaluwarsa 30 hari (purge harian dan saat diakses), log kunjungan tanpa isi request/header dan anonimisasi IP/user agent setelah 30 hari | `Feature/UserDataRetentionTest` |
| Aksi yang mengubah data menolak GET (405), termasuk `mycourse/process`, `mycourse/content_done`, dan `setting/upload/update` | `Feature/MutatingActionMethodTest` |
| Kebijakan role Manajemen User, log admin pelaku saat "login sebagai", Hapus + Anonimkan | `Feature/UserRolePolicyTest` |
| Pengaturan App/Whatsapp khusus Super Admin (menu dan URL langsung), akun Super Admin di daftar/filter/export dan log aktivitas Super Admin hanya untuk Super Admin (pencarian nama log hanya di PostgreSQL) | `Feature/AdminPrivilegeTest` |
| Landing page publik (tombol Masuk/Daftar dan Ke Dashboard), definisi statistik, cache Redis 60 menit, fallback cache lokal 5 menit saat Redis tidak tersedia atau menolak penulisan (tanpa query statistik ulang), fallback "Belum tersedia" tanpa cache, rate limit `429`, escaping judul pelatihan, tanpa data pribadi/isi soal, pengalihan ke `/login` beserta pesannya, purge harian tetap terpicu dari `/` | `Feature/LandingPageTest` |
| Kredensial env → Pengaturan, enkripsi di database dan migrasinya, form tanpa nilai rahasia, cache Redis terenkripsi dan pembersihannya | `Feature/AppCredentialsTest` |
| Filter pencarian aman dari SQL injection (input berisi tanda kutip/SQL diperlakukan sebagai teks) | `Feature/SqlInjectionFilterTest` |
| Pencarian: wildcard `%`/`_` dan tanda kutip dicari apa adanya, input array tidak menyebabkan error, jumlah data per halaman dibatasi pilihan yang tersedia, katalog berhalaman, pencarian log aktivitas, batas request pencarian | `Feature/SearchHardeningTest` |
| Soal ujian per pengerjaan (unik, tidak berubah saat dimuat ulang, soal baru didahulukan, soal dengan teks dan opsi sama dihitung satu), kepemilikan halaman ujian dan jawaban, halaman hasil tanpa perubahan data, syarat Post Test ulang/Pelatihan Ulang, validasi opsi jawaban, validasi `total_soal`, syarat bank soal saat Publish, tolak upload soal kembar | `Feature/ExamQuestionDrawTest` |
| Materi tidak dapat dilewati (urutan konten lewat URL, submateri dan kuis, Post Test), definisi selesai per tipe konten, aturan waktu video (request langsung ditolak, durasi dibaca saat upload dan lewat `content:video-duration`), link Office berlaku 5 menit, peserta lama tidak terkunci (migrasi `is_done`), file materi private (pemilik/admin/peserta lain/tamu), fallback file lama dan `content:make-private`, URL bertanda tangan Office | `Feature/LearningSequenceTest` |
| Pengaturan Batas Upload (khusus Super Admin, log, batas server, daftar tetap, upload yang tertutup), batas efektif per upload, pesan `413`, upload materi ke disk private, upload/download Informasi SMKPO (nama sama, file berbahaya, nama download, folder, path traversal) | `Feature/UploadLimitTest` |
| Viewer PDF: `/pdf/remote` tertutup (`404`), `/pdf` wajib login, URL host lain ditolak, tombol download/print tidak tampil | `Feature/PdfViewerTest` |
| Sanity check | `Unit/ExampleTest`, `Feature/ExampleTest` |

Tes berjalan dengan integrasi eksternal di-stub (reCAPTCHA, SMTP, WhatsApp, Telegram, Redis). Lulusnya tes **belum membuktikan**:
- pengiriman nyata lewat WhatsApp, Telegram, SMTP, atau Upstash;
- perilaku konkurensi dan migrasi di PostgreSQL staging;
- alur pembelajaran yang mengubah data (mengerjakan ujian, menyelesaikan kursus, upload). Smoke test baru memastikan halamannya tampil, belum menguji proses submit-nya.

### Aturan input yang sudah diterapkan

Registrasi memvalidasi email unik, NIK unik 16 digit, nomor kontak unik dengan panjang 10–14 karakter, nama/alamat/perusahaan, jabatan, konfirmasi password, reCAPTCHA, dan surat tugas PDF maksimal 2 MB. Password minimal delapan karakter dengan huruf besar, huruf kecil, angka, dan karakter khusus yang diizinkan validator. Jenis peserta hanya `Pelaku Usaha` atau `Pengawas`; Pelaku Usaha wajib mengisi detail jenis dan Pengawas diperiksa NIP 18 digit serta data SIASN.

Pencarian di halaman daftar (katalog, Pembelajaran Saya, Manajemen User, master data, monitoring, tiket, log aktivitas) hanya menerima teks (maksimal 100 karakter); `%`, `_`, dan `\` dicari sebagai karakter biasa, dan pilihan jumlah data per halaman di luar daftar kembali ke 10. Jumlah soal kuis (`total_soal`) wajib bilangan bulat minimal 1. Pelatihan hanya bisa di-**Publish** bila bank soal unik mencukupi satu putaran belajar tanpa soal berulang: soal Pre Test + 2 × soal Post Test (Pre Test, Post Test, Post Test ulang) untuk pelatihan, dan 2 × soal Kuis untuk setiap submateri yang memiliki kuis. Menyimpan kuis dengan bank soal kurang tetap diizinkan dengan peringatan. Upload format soal ditolak seluruhnya bila ada soal kembar (teks dan opsi sama) di dalam file atau dengan bank soal yang sudah ada; pesan menyebut nomor baris. Upload adalah satu-satunya cara menambah soal: action form `create`/`store`/`edit`/`update` soal tidak tersedia (404). Pelatihan yang sudah tayang tidak diperiksa ulang.

Controller pembelajaran membatasi tahapan berdasarkan status. Penilaian menggunakan ambang `score_min`; penyelesaian feedback mensyaratkan feedback dan rating survei yang diperiksa controller. Rujukan implementasi: `Auth/RegisterController.php` dan `MyCourseController.php`.

### Checklist penerimaan bisnis

| Skenario | Hasil yang perlu diperiksa |
| --- | --- |
| Registrasi valid/invalid dan data duplikat | Input invalid ditolak; data valid masuk alur OTP |
| OTP benar/salah dan kirim ulang | Aktivasi hanya berhasil melalui verifikasi yang sesuai; kegagalan gateway terlihat |
| Login, logout, reset password | Session dan akses setelah logout sesuai; reset mengikuti verifikasi |
| Peran dan kepemilikan data | Peserta tidak dapat mengelola master atau membuka data peserta lain |
| Pembelajaran lengkap dan pengulangan | Urutan materi, nilai, progres, dan hasil lulus/tidak lulus tersimpan sesuai konfigurasi |
| Feedback dan sertifikat | Rating wajib diperiksa, nomor tersimpan, identitas/template PDF benar; sertifikat hanya terbuka untuk pemiliknya dan Admin/Super Admin |
| Upload dan berbagi dokumen | Format/ukuran, akses, dan unduhan tervalidasi |
| Monitoring dan ekspor | Angka dan isi ekspor cocok dengan data peserta |
| Restart/recreate container | Upload tetap ada dan aplikasi dapat mengakses database |

Catat environment, revisi Git, skenario, hasil aktual, tanggal, dan bukti hasil ketika menjalankan checklist. Checklist ini merupakan panduan validasi, bukan laporan pengujian yang sudah lulus.

## Deployment

Repository belum menyediakan konfigurasi deployment produksi lengkap. Dockerfile root menjalankan server bawaan PHP dan Compose memakai bind mount untuk pengembangan.

Untuk deployment server:

1. Siapkan release source, PHP beserta extension yang sesuai, PostgreSQL, dan Nginx/Apache dengan document root ke `public/`. Jika memakai container produksi, sediakan konfigurasi web server + PHP-FPM dan persistensi storage secara eksplisit.
2. Jalankan `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`. Paket developer (Debugbar, Ignition, PHPUnit, Faker) tidak dipasang di produksi. Debugbar hanya terdaftar lewat package auto-discovery bila paket dev terpasang, misalnya di lokal lewat `./setup.sh`. Tetap gunakan `APP_DEBUG=false` pada produksi.
3. Sediakan konfigurasi/secret saat runtime: `APP_ENV=production`, `APP_URL` HTTPS, `APP_KEY` stabil, `SESSION_SECURE_COOKIE=true`, database dan integrasi. Simpan `.env` di luar image. Konfigurasi aplikasi memaksa skema HTTPS di luar environment `local`.
4. Pastikan pengguna PHP/web server dapat menulis `storage/` dan `bootstrap/cache/`. Sediakan storage persisten dan jalankan `php artisan storage:link`.
5. Backup database dan file upload. Tinjau `php artisan migrate --pretend` sebelum menjalankan `php artisan migrate --force` pada database tujuan. Jalankan seeder wilayah hanya bila diperlukan; selesaikan provisioning akun admin dan data master sebelum membuka akses pengguna.
6. Setelah perubahan versi PHP atau tag image, build ulang image tanpa cache dan dengan base image terbaru, misalnya `docker build --pull --no-cache -t pinter-smkpo:<tag> .`, lalu redeploy sesuai mekanisme environment tujuan (workflow `build_stg_image.yml` untuk staging). Untuk Docker lokal, `./build.sh --no-cache` membangun ulang semua layer tetapi **tidak** menarik ulang base image; jalankan `docker pull php:8.4.27-fpm-trixie` lebih dulu bila perlu. Mengubah tag di repository tidak memperbarui server yang sudah berjalan. Verifikasi di runtime tujuan: `php -v` minimal 8.4.27 (atau paket distro dengan backport), dan `php -i | grep session.upload_progress.enabled` bernilai `Off`.
7. Jalankan `php artisan config:cache` dan `php artisan view:cache`, lalu reload proses aplikasi dan lakukan checklist validasi. Kode aplikasi membaca konfigurasi lewat `config()`, tidak memanggil `env()` langsung di luar folder `config/`, sehingga `config:cache` aman. Ulangi `config:cache` setiap kali `.env` berubah. `route:cache` **belum** bisa dipakai karena beberapa route memakai nama yang sama (`login`).
8. Pantau log aplikasi, kegagalan integrasi, kapasitas storage, dan backup. Rollback dilakukan dengan release sebelumnya serta strategi pemulihan database yang sesuai perubahan skema; rollback image saja tidak mengembalikan migrasi.

### Checklist sebelum deploy

Konfigurasi `.env` server:

- [ ] `OTP_HMAC_KEY` berisi nilai acak minimal 32 byte (mis. `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`).
- [ ] `APP_NAME` berisi nama yang mudah dibaca, karena tampil di pesan OTP dan email.
- [ ] Delapan komponen SMTP tersedia dengan `MAIL_MAILER=smtp`: `MAIL_MAILER`, `MAIL_ENCRYPTION`, `MAIL_FROM_*` wajib di env; host/port/username/password dari `MAIL_*` di env, atau dari Pengaturan → App bila `MAIL_HOST` kosong. Domain pengirim memiliki SPF, DKIM, serta DMARC. Bila tidak, langkah verifikasi email dilewati otomatis.
- [ ] Redis: `REDIS_HOST_FROM_URL` (Upstash, `rediss://`/`tls://`) dan/atau `REDIS_HOST` + `REDIS_PORT` (+ `REDIS_PASSWORD` bila dipakai).
- [ ] `QUEUE_CONNECTION` (`sync`, atau `database`/`redis` dengan worker `php artisan queue:work`).
- [ ] Container staging menerima `.env` saat runtime. Tanpa `.env`, aplikasi menganggap dirinya production dan memakai WhatsApp.

Build dan rilis:

- [ ] Build image dengan `docker build --pull --no-cache -t pinter-smkpo:<tag> .` lalu redeploy.
- [ ] Backup database **wajib** sebelum migrasi privasi. Ada 4 migrasi baru: persetujuan S&K (`users.terms_*`, `user_consents`), pengosongan `visits.request`/`headers`, FK tiket/dokumen menjadi `SET NULL`, dan `log_activities.admin_id`. Pengosongan `visits` serta purge pertama (menghapus semua registrasi `Pengajuan` yang lebih dari 30 hari) tidak dapat dibatalkan. Jalankan `./migrate.sh --status` lalu `./migrate.sh`.
- [ ] Migrasi soal ujian dan index (3 migrasi `2026_11_0*`): (1) memperbaiki pengerjaan lama yang berisi soal ganda (baris ganda dihapus, jawaban yang sudah diisi dipertahankan, pengerjaan yang belum dijawab sama sekali dipotong ke `total_soal`, nomor soal diurutkan ulang; poin dan nilai tidak dihitung ulang; daftar pengerjaan yang diperbaiki dicatat di log aplikasi) lalu menambah unique index pada `course_user_questions`; (2) membuat tabel `course_user_question_draws` dan mengisinya dari soal yang sudah pernah diberikan; (3) menambah index pada kolom yang dipakai navigasi dan log aktivitas (index yang sudah ada dilewati). Penghapusan baris ganda tidak dapat dibatalkan: backup database dulu. Tidak membutuhkan extension PostgreSQL tambahan. Jumlah pengerjaan yang akan diperbaiki dapat dicek lebih dulu dengan `select count(*) from (select course_user_id, quiz_id from course_user_questions group by course_user_id, quiz_id having count(*) > count(distinct question_id) or count(*) > count(distinct "order")) t;`.
- [ ] Dependency baru `james-heinrich/getid3` (pembaca durasi video, tanpa extension PHP tambahan): build ulang image atau jalankan `composer install --no-dev` sesuai `composer.lock`.
- [ ] Migrasi materi dan batas upload (3 migrasi `2026_11_12_*`): kolom `course_user_contents.is_done`/`is_done_at` (konten yang sudah `is_view` diisi selesai), kolom batas upload di `apps` (kosong = default 50 MB + semua tipe), dan kolom `duration_video` di `contents` serta `course_user_contents`. Backup database dulu.
- [ ] Setelah migrasi (dan setelah `content:make-private` bila dijalankan), isi durasi video lama: `php artisan content:video-duration`. Aman dijalankan ulang; video yang durasinya tidak terbaca dilaporkan dan hanya memakai syarat 90% di player sampai di-upload ulang.
- [ ] Materi private: setelah backup folder `storage/`, jalankan `php artisan content:make-private` (laporan saja), lalu `php artisan content:make-private --force` untuk memindahkan file dari `storage/app/public/course/content` ke `storage/app/course/content`. Sebelum dipindah, file lama tetap terbaca oleh aplikasi tetapi masih terbuka lewat `/storage`. File yang sudah ada di kedua lokasi dilewati dan dilaporkan.
- [ ] (PIC server) `APP_URL` di staging/production **harus** sama dengan domain yang dipakai users (skema dan host). Bila berbeda, viewer PDF materi menolak URL file materi dan PDF tidak tampil.
- [ ] (PIC server) Samakan batas upload web server (Nginx `client_max_body_size` / Apache `LimitRequestBody`) dengan batas PHP (64 MB). Nilainya belum diketahui; tanpa itu upload besar ditolak web server sebelum sampai ke aplikasi.
- [ ] Jalankan migrasi di luar jam sibuk: pembuatan index mengunci operasi tulis pada tabel yang di-index (antara lain `course_users`, `course_user_questions`, `log_activities`) selama index dibangun.
- [ ] Deskripsi pelatihan/submateri/konten/event, label soal, tiket (`description`, `respond`), dan komentar pelatihan kini ditampilkan sebagai teks (HTML di-escape). Pastikan data lama tidak berisi tag HTML, misalnya `select count(*) from courses where description ~ '<[a-zA-Z/]';` (ulangi untuk `tickets.description`, `tickets.respond`, `course_user_comments.comment`, `events.title`, dan `events.description`; untuk event cukup hitung yang belum dihapus dengan tambahan `and deleted_at is null`). Bila hasilnya 0, tidak ada perubahan tampilan.
- [ ] Pastikan `SESSION_SECURE_COOKIE=true` di staging/production (HTTPS), lalu `php artisan config:cache` dan `php artisan view:cache` bila server memakai cache.
- [ ] Backup database, lalu jalankan migrasi: `./migrate.sh` (menampilkan SQL dan meminta konfirmasi) atau manual `php artisan migrate --pretend` lalu `php artisan migrate --force`. Setelah itu `php artisan config:cache` dan `php artisan view:cache`.
- [ ] (PIC server) `WATZAP_API_KEY` di `.env`: pastikan **valid**, atau **kosongkan** bila key dikelola dari Pengaturan → Whatsapp. Bila terisi, key env yang dipakai dan nomor pengirimnya adalah nomor **pertama** di akun WatZap tersebut (sebelumnya OTP selalu memakai key dari database).
- [ ] (PIC server) SMTP: biarkan `MAIL_HOST` terisi bila SMTP dikelola di env; kosongkan bila ingin memakai isian Pengaturan → App. `MAIL_MAILER`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_*` tetap wajib di env.
- [ ] Migrasi `2026_11_09_000000_encrypt_credentials_in_apps_table` mengenkripsi kredensial di tabel `apps` dengan `APP_KEY`. Jalankan dengan `APP_KEY` yang sama dengan aplikasi; jangan mengganti `APP_KEY` sesudahnya tanpa mengisi ulang API key WatZap dan password SMTP di Pengaturan.
- [ ] Di runtime tujuan: `php -v` minimal 8.4.27 dan `php -i | grep session.upload_progress.enabled` bernilai `Off`.

Uji setelah deploy:

- [ ] Uji end-to-end di staging: registrasi WA → Email → Aktif, reset password (WA dan email), ganti nomor, verifikasi email user lama, dan unduh sertifikat.
- [ ] Uji privasi di staging (UAT): halaman S&K/Kebijakan Privasi, checkbox registrasi, persetujuan ulang setelah login, banner cookie; Manajemen User dengan akun Admin dan Super Admin (aturan role, log "Admin X sebagai Peserta Y"); Hapus + Anonimkan lalu daftar ulang dengan email/NIK/No WA yang sama; ukur durasi purge pertama setelah deploy.
- [ ] Uji hak akses (UAT): Admin tidak melihat menu **Pengaturan → App/Whatsapp** (submenu Pengaturan di bawah Informasi SMKPO tetap ada) dan mendapat 403 di `setting/app/index` serta `setting/watzap/index`; Super Admin melihat akun Super Admin lain di Pengguna; sumber kredensial (env/Pengaturan) yang tampil di Pengaturan sesuai `.env` server; OTP WhatsApp dan email terkirim setelah migrasi enkripsi.
- [ ] Uji materi (UAT): urutan materi dan submateri tidak bisa dilewati lewat URL; video selesai setelah diputar 90% dan halamannya terbuka minimal 90% durasi (tidak bisa dipercepat dengan seek), iframe setelah durasinya, dokumen lewat **Tandai selesai & lanjut**; file materi tidak terbuka tanpa login (termasuk URL `/storage/course/content/...` setelah `content:make-private`); viewer PPT/DOC (Office Online) tetap menampilkan file lewat URL bertanda tangan 5 menit (**belum diverifikasi** di staging); tombol download/print viewer PDF tidak tampil.
- [ ] Uji Batas Upload (UAT): ubah ukuran/tipe di Pengaturan → Batas Upload, lalu coba upload di Informasi SMKPO, materi, dan tiket; file di atas batas ditolak dengan pesan yang menyebut batasnya; Admin mendapat 403 di `setting/upload/index`.
- [ ] Uji pembukaan Pre Test yang sama di dua tab bersamaan di PostgreSQL staging: peserta tetap mendapat satu set soal bernomor 1..n.
- [ ] Uji verifikasi OTP paralel (dua submit kode yang sama bersamaan) di PostgreSQL staging. Hanya satu yang boleh berhasil.

Default queue adalah `sync` sehingga pekerjaan berjalan dalam request. Jika diubah menjadi asynchronous, siapkan worker `queue:work` dan restart worker saat deployment. `app/Console/Kernel.php` belum mendefinisikan jadwal aktif; kebutuhan cron harus mengikuti job yang benar-benar diaktifkan.

## Pemecahan masalah

| Gejala | Pemeriksaan |
| --- | --- |
| Login/CSRF/session gagal pada HTTP lokal | `SESSION_SECURE_COOKIE=false`, `APP_URL`, dan izin storage |
| Database tidak dapat dijangkau dari container | `DB_HOST`, port, firewall, serta izin koneksi PostgreSQL; localhost container bukan host |
| Class Debugbar tidak ditemukan | Cache package lama masih menyebut Debugbar setelah dependency dev dihapus. Hapus `bootstrap/cache/packages.php` dan `bootstrap/cache/services.php`, lalu jalankan `php artisan package:discover` |
| Composer gagal memeriksa platform | Versi PHP/extension terhadap `composer.lock`; jangan melewati pemeriksaan dengan `--ignore-platform-reqs` |
| Upload tidak terlihat | Symlink `public/storage` (diperbaiki otomatis oleh `./run.sh`), isi `storage/app/public` di host, dan izin baca/tulis |
| OTP/registrasi Pengawas gagal | Kredensial dan respons Telegram/WhatsApp/SIASN serta konfigurasi reCAPTCHA |
| Docker tidak dapat terhubung ke daemon | Jalankan Docker Desktop, `colima start`, atau service Docker Engine, lalu periksa `docker info` |
