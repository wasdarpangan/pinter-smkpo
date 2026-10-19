# PINTER SMKPO

**Pembelajaran Terintegrasi Sistem Manajemen Keamanan Pangan Olahan** adalah aplikasi pembelajaran berbasis web untuk peserta Pelaku Usaha dan Pengawas. Aplikasi menyediakan materi, pre test, kuis, post test, evaluasi pembelajaran, dan sertifikat PDF, serta pengelolaan dan monitoring oleh admin.

Dokumentasi ini mengikuti kode dalam repository. Keberhasilan instalasi, migrasi pada database kosong, integrasi eksternal, dan seluruh alur bisnis tetap perlu diverifikasi di lingkungan tujuan.

## Proses bisnis

1. **Registrasi:** peserta mengisi identitas, perusahaan/instansi, jenis peserta, nomor kontak, dan surat tugas. Pengawas juga melalui pemeriksaan NIP melalui SIASN. Akun dibuat dengan status `Pengajuan`, lalu menjadi `Aktif` setelah verifikasi OTP.
2. **Masuk dan memilih pembelajaran:** peserta mengakses dashboard dan katalog pelatihan. Pelatihan yang diikuti tercatat sebagai `CourseUser` dan ditampilkan di menu pembelajaran peserta.
3. **Belajar dan mengerjakan evaluasi:** alur mencakup `Belum Aktif`, `Pre Test`, `Selesai Pre Test`, `Pembelajaran`, `Kuis`, `Selesai Kuis`, `Post Test`, dan `Selesai Post Test`. Urutan materi/submateri dan keberadaan kuis mengikuti konfigurasi pelatihan. Nilai dibandingkan dengan `score_min` pada kuis untuk menentukan `Lulus`/`Tidak Lulus`; tersedia alur pengulangan.
4. **Feedback dan sertifikat:** peserta mengisi rating survei dan feedback. Penyimpanan feedback mengubah status menjadi `Selesai`, mengaktifkan sertifikat, dan menghasilkan nomor sertifikat tahunan. Sertifikat dapat ditampilkan/diunduh sebagai PDF. Kode penerbitan berada di `MyCourseController`; jangan menganggap kelulusan saja otomatis menerbitkan sertifikat.
5. **Administrasi:** pengelola menyiapkan kategori, pelatihan, submateri, konten, pertanyaan, kuis, survei, dan konfigurasi sertifikat; mengelola pengguna; memonitor pembelajaran dan ulasan; serta mengekspor data.
6. **Fitur pendukung:** profil peserta, tiket, berbagi dokumen, pengaturan aplikasi/gateway, dan log aktivitas. Route fitur event masih dinonaktifkan dalam `routes/web.php`.

Peran yang dikenali helper aplikasi adalah `Super Admin`, `Admin`, dan `Peserta`. Pemeriksaan akses tersebar pada middleware, controller, dan helper; keberadaan nama peran tidak berarti semua route telah diuji otorisasinya.

## Arsitektur dan struktur

| Lokasi | Fungsi |
| --- | --- |
| `app/Http/Controllers` | Proses autentikasi, pembelajaran, sertifikat, administrasi, monitoring, dan integrasi |
| `app/Models` | Model Eloquent untuk pengguna, pelatihan, progres, evaluasi, sertifikat, dan data pendukung |
| `app/Helpers` | Helper peran, konversi, referensi, dan integrasi/utilitas |
| `routes/web.php` | Route utama aplikasi, termasuk beberapa respons JSON |
| `routes/api.php` | Route `/api/user` dengan middleware Sanctum |
| `resources/views` | Tampilan Blade |
| `setup.sh`, `run.sh`, `build.sh`, `stop.sh`, `scripts/common.sh` | Setup lokal, menjalankan aplikasi, serta start/stop Docker |
| `public` | Document root web, aset aplikasi dan pustaka tampilan |
| `database/migrations`, `database/seeders` | Skema database dan seeder |
| `storage` | Upload, cache, session, log, dan hasil runtime; perlu persistensi |
| `tests`, `phpunit.xml` | Konfigurasi dan tes PHPUnit |

Backend memakai Laravel 8.83 dan PHP 8.3. Konfigurasi contoh memakai PostgreSQL; jangan mengasumsikan kompatibilitas MySQL tanpa pengujian query dan migrasi. Frontend memakai Blade, jQuery, dan aset statis di `public/` (`public/asse`, `public/js`, `public/css`). Pembuatan PDF memakai Dompdf dan ekspor spreadsheet memakai Laravel Excel.

Aset frontend ditulis manual dan langsung dipakai layout (misalnya `public/js/app.js` dan `public/css/app.css`); tidak ada proses build frontend, sehingga Node.js/npm tidak diperlukan. Toolchain Laravel Mix lama (`package.json`, `webpack.mix.js`, `resources/js`, `resources/sass`) sudah dihapus karena tidak dipakai, dan menjalankannya dulu justru menimpa kedua file tersebut.

### Dependency dan versi

| File | Isi |
| --- | --- |
| `composer.json` / `composer.lock` | Dependency PHP. Semua versi ditulis **exact** (tanpa `^`/`~`), `minimum-stability` = `stable`, dan `config.platform.php` = `8.3.0` agar resolusi selalu untuk PHP 8.3 |

`composer.json` mencatat tiga package di `config.policy.advisories.ignore`: `laravel/framework`, `league/flysystem`, dan `dompdf/dompdf`. Ketiganya **tidak memiliki versi bebas security advisory yang kompatibel dengan Laravel 8**; perbaikannya baru tersedia setelah upgrade major Laravel. Tanpa pengecualian ini Composer 2.10 menolak `composer update`. `composer audit` tetap menampilkannya sebagai *ignored advisories*. Hapus pengecualian tersebut setelah upgrade framework.

Composer memasang dependency ke `vendor/` milik project ini saja (mirip `node_modules`). PHP tidak memiliki virtual environment seperti Python; interpreter yang dipakai adalah binary PHP 8.3 yang ditemukan `setup.sh`/`run.sh` (lihat `scripts/common.sh`) dan bisa dipaksa dengan `PINTER_PHP_BIN=/path/ke/php`.

## Menjalankan secara lokal

### Setup sekali

Dari root repository:

```bash
./setup.sh           # cek + install PHP 8.3, Composer, dependency, APP_KEY, storage link
./setup.sh --check   # hanya laporan, tidak mengubah apa pun
./setup.sh --yes     # setujui instalasi paket sistem tanpa prompt
```

`setup.sh` mendukung macOS (Homebrew atau MacPorts) dan Linux (apt atau dnf). Instalasi paket sistem selalu meminta konfirmasi dan memakai `sudo` bila diperlukan. Bila Composer belum tersedia, Composer `2.10.3` diunduh ke `.tools/` (di-ignore Git) dan diverifikasi dengan SHA-256 yang ditanam di script. Script tidak pernah menimpa `.env`, tidak membuat ulang `APP_KEY` yang sudah terisi, tidak menjalankan migrasi/seeder, dan tidak mencetak secret.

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

```bash
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
php artisan laravolt:indonesia:seed   # opsional: data wilayah, tidak dipakai code aplikasi saat ini
```

Jangan memakai `migrate:fresh`, `migrate:refresh`, atau `migrate:reset` pada database bersama. `--pretend` membantu meninjau SQL tetapi bukan bukti migrasi akan berhasil.

Migrasi `2014_10_12_000000_create_users_table.php` membuat tiga akun bawaan dengan password sama dengan email (`superadmin@pom.go.id`, `admin@pom.go.id`, `peserta@pom.go.id`). Akun tersebut hanya untuk pengembangan; pastikan tidak ada di staging/production atau ganti password-nya. `DatabaseSeeder` kosong; data referensi bisnis dan contoh pelatihan tidak tersedia.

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
| WhatsApp/Watzap | `WHATSAPP_TOKEN`, `WATZAP_API_KEY`, `WHATSAPP_DEVICE_ID`, serta pengaturan gateway aplikasi |
| Telegram | `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` |
| reCAPTCHA registrasi | `CAPTCHA_SITEKEY`, `CAPTCHA_SECRET` sesuai domain lingkungan |
| Email | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, kredensial dan pengirim `MAIL_*` |
| S3, bila disk dikonfigurasi memakai S3 | Variabel `AWS_*` |
| Redis, bila dipilih sebagai backend | `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` dan extension/client yang sesuai |
| Reverse proxy (IP asli pengunjung) | `TRUSTED_PROXIES` (IP/CIDR dipisah koma). Default: loopback dan jaringan privat (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`); persempit ke IP proxy di produksi. Hanya `X-Forwarded-For` yang dipercaya; port aplikasi wajib hanya bisa diakses lewat proxy |
| Batas tombol "Cek" registrasi (per IP per menit) | `RATE_LIMIT_SIASN_LOOKUP_PER_MINUTE`, `RATE_LIMIT_WHATSAPP_CHECK_PER_MINUTE`, `RATE_LIMIT_TELEGRAM_CHECK_PER_MINUTE` (default 10). Naikkan bila banyak peserta mendaftar dari satu jaringan kantor |

Nilai contoh bukan kredensial operasional. Gunakan akun layanan untuk lingkungan pengujian agar validasi OTP/notifikasi tidak mengirim ke pengguna sebenarnya.

## Docker

| File | Fungsi |
| --- | --- |
| `Dockerfile` | Image aplikasi `php:8.3.35-fpm-trixie` + Composer `2.10.3`, dependency dari `composer.lock`, server bawaan PHP dengan router `server.php`. Juga dipakai workflow `build_stg_image.yml` |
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
- Bila `DB_HOST` di `.env` adalah `localhost`/`127.0.0.1`, `build.sh` mengarahkan container ke `host.docker.internal`, karena di dalam container `localhost` adalah container itu sendiri.

Service `redis` disiapkan untuk rencana pemakaian Redis (cache/session/queue) dan **belum dipakai aplikasi**: `CACHE_DRIVER`, `SESSION_DRIVER`, dan `QUEUE_CONNECTION` masih `file`/`sync`, dan image aplikasi belum memiliki client Redis (extension `phpredis` atau package `predis/predis`). Dari container aplikasi, Redis dapat dijangkau dengan `REDIS_HOST=redis` dan `REDIS_PORT=6379`; dari host melalui `127.0.0.1:6379` (ubah dengan `FORWARD_REDIS_PORT`). Data tersimpan di volume `pinter-smkpo_redis-data` dan tidak terhapus oleh `./stop.sh`. Untuk mengaktifkannya nanti: pasang client Redis di Dockerfile, lalu ubah driver terkait di `.env` menjadi `redis`.

Batas upload PHP di image adalah 64 MB (`upload_max_filesize`/`post_max_size`), mengikuti validasi terbesar di aplikasi (konten 50.000 KB). Server bawaan PHP cocok untuk pengembangan dan validasi; produksi tetap membutuhkan web server yang sesuai seperti Nginx + PHP-FPM.

```bash
docker compose logs --tail 100 app
docker compose exec app php artisan migrate:status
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

Gunakan `.env.testing` dengan database pengujian terpisah dan `APP_KEY` yang valid. `phpunit.xml` belum menetapkan koneksi database pengujian sehingga jangan menjalankan tes dengan asumsi database otomatis terisolasi.

Tes saat ini hanya `Unit/ExampleTest` (assertion sederhana) dan `Feature/ExampleTest` (respons GET `/` harus 200). Lulusnya kedua tes **belum membuktikan** alur OTP, otorisasi, pembelajaran, sertifikat, upload, ataupun integrasi bekerja.

### Aturan input yang sudah diterapkan

Registrasi memvalidasi email unik, NIK unik 16 digit, nomor kontak unik dengan panjang 10–14 karakter, nama/alamat/perusahaan, jabatan, konfirmasi password, reCAPTCHA, dan surat tugas PDF maksimal 2 MB. Password minimal delapan karakter dengan huruf besar, huruf kecil, angka, dan karakter khusus yang diizinkan validator. Jenis peserta hanya `Pelaku Usaha` atau `Pengawas`; Pelaku Usaha wajib mengisi detail jenis dan Pengawas diperiksa NIP 18 digit serta data SIASN.

Controller pembelajaran membatasi tahapan berdasarkan status. Penilaian menggunakan ambang `score_min`; penyelesaian feedback mensyaratkan feedback dan rating survei yang diperiksa controller. Rujukan implementasi: `Auth/RegisterController.php` dan `MyCourseController.php`.

### Checklist penerimaan bisnis

| Skenario | Hasil yang perlu diperiksa |
| --- | --- |
| Registrasi valid/invalid dan data duplikat | Input invalid ditolak; data valid masuk alur OTP |
| OTP benar/salah dan kirim ulang | Aktivasi hanya berhasil melalui verifikasi yang sesuai; kegagalan gateway terlihat |
| Login, logout, reset password | Session dan akses setelah logout sesuai; reset mengikuti verifikasi |
| Peran dan kepemilikan data | Peserta tidak dapat mengelola master atau membuka data peserta lain |
| Pembelajaran lengkap dan pengulangan | Urutan materi, nilai, progres, dan hasil lulus/tidak lulus tersimpan sesuai konfigurasi |
| Feedback dan sertifikat | Rating wajib diperiksa, nomor tersimpan, identitas/template PDF benar |
| Upload dan berbagi dokumen | Format/ukuran, akses, dan unduhan tervalidasi |
| Monitoring dan ekspor | Angka dan isi ekspor cocok dengan data peserta |
| Restart/recreate container | Upload tetap ada dan aplikasi dapat mengakses database |

Catat environment, revisi Git, skenario, hasil aktual, tanggal, dan bukti hasil ketika menjalankan checklist. Checklist ini merupakan panduan validasi, bukan laporan pengujian yang sudah lulus.

## Deployment

Repository belum menyediakan konfigurasi deployment produksi lengkap. Dockerfile root menjalankan server bawaan PHP dan Compose memakai bind mount untuk pengembangan.

Untuk deployment server:

1. Siapkan release source, PHP beserta extension yang sesuai, PostgreSQL, dan Nginx/Apache dengan document root ke `public/`. Jika memakai container produksi, sediakan konfigurasi web server + PHP-FPM dan persistensi storage secara eksplisit.
2. Jalankan `composer install --no-interaction --prefer-dist --optimize-autoloader`. Saat ini `config/app.php` mendaftarkan provider Debugbar secara eksplisit, sehingga **jangan langsung memakai `--no-dev`** sebelum registrasi provider disesuaikan. Gunakan `APP_DEBUG=false` dan `DEBUGBAR_ENABLED=false` pada produksi.
3. Sediakan konfigurasi/secret saat runtime: `APP_ENV=production`, `APP_URL` HTTPS, `APP_KEY` stabil, `SESSION_SECURE_COOKIE=true`, database dan integrasi. Simpan `.env` di luar image. Konfigurasi aplikasi memaksa skema HTTPS di luar environment `local`.
4. Pastikan pengguna PHP/web server dapat menulis `storage/` dan `bootstrap/cache/`. Sediakan storage persisten dan jalankan `php artisan storage:link`.
5. Backup database dan file upload. Tinjau `php artisan migrate --pretend` sebelum menjalankan `php artisan migrate --force` pada database tujuan. Jalankan seeder wilayah hanya bila diperlukan; selesaikan provisioning akun admin dan data master sebelum membuka akses pengguna.
6. Jalankan `php artisan view:cache`, lalu reload proses aplikasi dan lakukan checklist validasi. Jangan langsung memakai `config:cache`: beberapa helper/provider masih memanggil `env()` di luar file konfigurasi sehingga perilakunya perlu ditinjau terlebih dahulu. `route:cache` juga perlu penyesuaian karena terdapat route closure.
7. Pantau log aplikasi, kegagalan integrasi, kapasitas storage, dan backup. Rollback dilakukan dengan release sebelumnya serta strategi pemulihan database yang sesuai perubahan skema; rollback image saja tidak mengembalikan migrasi.

Default queue adalah `sync` sehingga pekerjaan berjalan dalam request. Jika diubah menjadi asynchronous, siapkan worker `queue:work` dan restart worker saat deployment. `app/Console/Kernel.php` belum mendefinisikan jadwal aktif; kebutuhan cron harus mengikuti job yang benar-benar diaktifkan.

## Pemecahan masalah

| Gejala | Pemeriksaan |
| --- | --- |
| Login/CSRF/session gagal pada HTTP lokal | `SESSION_SECURE_COOKIE=false`, `APP_URL`, dan izin storage |
| Database tidak dapat dijangkau dari container | `DB_HOST`, port, firewall, serta izin koneksi PostgreSQL; localhost container bukan host |
| Class Debugbar tidak ditemukan | Dependency dev belum dipasang tetapi provider masih terdaftar |
| Composer gagal memeriksa platform | Versi PHP/extension terhadap `composer.lock`; jangan melewati pemeriksaan dengan `--ignore-platform-reqs` |
| Upload tidak terlihat | Symlink `public/storage` (diperbaiki otomatis oleh `./run.sh`), isi `storage/app/public` di host, dan izin baca/tulis |
| OTP/registrasi Pengawas gagal | Kredensial dan respons Telegram/WhatsApp/SIASN serta konfigurasi reCAPTCHA |
| Docker tidak dapat terhubung ke daemon | Jalankan Docker Desktop, `colima start`, atau service Docker Engine, lalu periksa `docker info` |
