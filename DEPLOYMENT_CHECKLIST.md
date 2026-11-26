# Checklist Deployment Production PINTeR SMKPO

Checklist ini untuk PIC yang melakukan deployment ke server (VPS) production. Centang setiap butir (`[x]`) dan simpan catatannya sebagai bukti deployment. Penjelasan cara kerja aplikasi, konfigurasi, dan langkah deployment umum ada di [README.md](README.md#deployment).

| Atribut | Isian |
| --- | --- |
| Tanggal deployment | |
| PIC | |
| Versi/tag yang dideploy (`git describe --tags --always`) | |
| Versi sebelumnya (untuk rollback) | |
| Lokasi backup database dan `storage/` | |

## 1. Checklist keamanan sebelum go-live

Source code versi lama yang disalin dari server production berisi **backdoor login dengan master password** (fungsi `getByPass()` di `app/Helpers/Reference.php`, dicek di `LoginController`, dapat dipakai untuk login ke akun mana pun termasuk Super Admin), credential SIASN dan API key WhatsApp yang tertulis langsung di kode, halaman spam judi online (`public/style/sthai*`), sisipan kode ke situs luar di `public/index.php`, dan `public/_i_.php` (`phpinfo()`). Semuanya sudah dihapus dari branch rilis ini, tetapi **masih ada di branch `main`** dan kemungkinan masih berjalan di server production lama. Server production lama harus dianggap pernah dibobol.

- [ ] Merge branch rilis ini ke `main`. Sampai merge dilakukan, **jangan deploy dari `main`**.
- [ ] Selama production masih menjalankan versi lama, backdoor master password tetap aktif. Segera deploy rilis ini, atau hotfix production lama dengan menghapus pengecekan `$by_pass` di `LoginController` sambil menunggu go-live.
- [ ] Periksa Log Aktivitas (`log_activities`, aktivitas "Login Aplikasi") untuk login ke akun Admin/Super Admin dari IP atau waktu yang tidak wajar, lalu periksa perubahan data oleh akun tersebut.
- [ ] (PIC server) Pindai folder deploy SMKPO lama **dan** kedua webapp lain di VPS, misalnya `grep -rIl --include='*.php' -E 'purefine|eval\(base64_decode|gzinflate\(|shell_exec|passthru' <webroot>` dan `find <webroot>/storage <webroot>/public/storage -name '*.php'`. Folder `style/sthai*`, file `_i_.php`, dan file `.php` di dalam `storage/` tidak boleh ada. Bila ditemukan file mencurigakan, simpan salinannya sebagai bukti sebelum dihapus dan laporkan ke pemilik produk.
- [ ] Jangan menyalin folder `public/` lama ke deployment baru. Deploy dari repository; dari server lama yang dibawa hanya database dan `storage/app` setelah dipindai.
- [ ] Ganti **semua** credential lama: `APP_KEY`, password database, WatZap, SMTP, SIASN, Telegram, Redis, serta akses SSH/panel hosting. Mengganti `APP_KEY` membuat semua sesi logout, dan credential yang tersimpan terenkripsi di Pengaturan perlu diisi ulang.
- [ ] Ganti key reCAPTCHA (`CAPTCHA_SECRET`/`CAPTCHA_SITEKEY`) yang pernah tercantum di `.env.example` versi lama (masih ada di riwayat git): buat key baru di konsol Google reCAPTCHA, isi di `.env` server, lalu hapus key lama. `.env.example` sekarang hanya berisi placeholder.
- [ ] Minta semua Admin dan Super Admin mengganti password aplikasi setelah go-live.
- [ ] Periksa Google Search Console untuk domain SMKPO dan ajukan penghapusan URL spam yang masih terindeks. Langkah Search Console untuk aplikasi baru ada di [bagian 4](#4-seo-dan-indexing-pic-server).
- [ ] Setelah deploy, pastikan URL berikut menghasilkan `404`: `/_i_.php`, `/style/sthai/`, `/img/stamp-bpom.png`, serta file lama di `/storage/import/`, `/storage/letter_of_assignment/`, `/storage/ticket/fs/`, `/storage/profile/`, dan `/storage/course/question/` (setelah command `*:make-private --force` di checklist berikut).
- [ ] Environment UAT dapat dibuka users lewat **HTTPS** dari perangkat mereka sendiri, dengan `APP_ENV=production` agar OTP terkirim lewat WhatsApp. Aplikasi memaksa skema `https` di luar `APP_ENV=local`.

## 2. Checklist sebelum deploy

Konfigurasi `.env` server:

- [ ] `OTP_HMAC_KEY` berisi nilai acak minimal 32 byte (mis. `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`).
- [ ] `APP_NAME` berisi nama yang mudah dibaca, karena tampil di pesan OTP dan email.
- [ ] Delapan komponen SMTP tersedia dengan `MAIL_MAILER=smtp`: `MAIL_MAILER`, `MAIL_ENCRYPTION`, `MAIL_FROM_*` wajib di env; host/port/username/password dari Pengaturan → App bila Host Mail di sana terisi, selain itu dari `MAIL_*` di env. Domain pengirim memiliki SPF, DKIM, serta DMARC. Bila tidak, langkah verifikasi email dilewati otomatis.
- [ ] Redis: `REDIS_HOST_FROM_URL` (Upstash, `rediss://`/`tls://`) dan/atau `REDIS_HOST` + `REDIS_PORT` (+ `REDIS_PASSWORD` bila dipakai).
- [ ] `QUEUE_CONNECTION` (`sync`, atau `database`/`redis` dengan worker `php artisan queue:work`).
- [ ] (Opsional) `RATE_LIMIT_LOGIN_PER_MINUTE` (default 5) dan `RATE_LIMIT_LOGIN_PER_MINUTE_PER_IP` (default 60). Naikkan batas per IP bila pelatihan diikuti banyak peserta dari satu jaringan kantor yang login bersamaan.
- [ ] (Opsional) `CONTENT_IFRAME_ALLOWED_HOSTS`, mis. `www.youtube.com,www.youtube-nocookie.com`. Isi setelah menjalankan `php artisan content:check-iframe-links` agar host materi yang sudah dipakai tidak tertolak.
- [ ] `APP_ENV=production` di production: selain OTP lewat WhatsApp, login juga mewajibkan reCAPTCHA, jadi `CAPTCHA_SITEKEY`/`CAPTCHA_SECRET` harus valid untuk domain tersebut.
- [ ] Container staging menerima `.env` saat runtime. Tanpa `.env`, aplikasi menganggap dirinya production dan memakai WhatsApp.

Build dan rilis:

- [ ] Build image dengan `docker build --pull --no-cache -t pinter-smkpo:<tag> .` lalu redeploy. Untuk stack Compose, `./build.sh --no-cache` setelah `docker pull php:8.4.27-fpm-trixie nginx:1.30.6-alpine`.
- [ ] Web server produksi berubah dari server bawaan PHP ke Nginx + PHP-FPM (service `web` + `app`). Nama container baru `pinter-smkpo-web`; container `pinter-smkpo-app` tidak lagi mempublikasikan port. Reverse proxy host tetap diarahkan ke `127.0.0.1:<port APP_URL>`.
- [ ] Backup database **wajib** sebelum migrasi privasi. Ada 4 migrasi baru: persetujuan S&K (`users.terms_*`, `user_consents`), pengosongan `visits.request`/`headers`, FK tiket/dokumen menjadi `SET NULL`, dan `log_activities.admin_id`. Pengosongan `visits` serta purge pertama (menghapus semua registrasi `Pengajuan` yang lebih dari 30 hari) tidak dapat dibatalkan. Jalankan `./migrate.sh --status` lalu `./migrate.sh`.
- [ ] Migrasi soal ujian dan index (3 migrasi `2026_11_0*`): (1) memperbaiki pengerjaan lama yang berisi soal ganda (baris ganda dihapus, jawaban yang sudah diisi dipertahankan, pengerjaan yang belum dijawab sama sekali dipotong ke `total_soal`, nomor soal diurutkan ulang; poin dan nilai tidak dihitung ulang; daftar pengerjaan yang diperbaiki dicatat di log aplikasi) lalu menambah unique index pada `course_user_questions`; (2) membuat tabel `course_user_question_draws` dan mengisinya dari soal yang sudah pernah diberikan; (3) menambah index pada kolom yang dipakai navigasi dan log aktivitas (index yang sudah ada dilewati). Penghapusan baris ganda tidak dapat dibatalkan: backup database dulu. Tidak membutuhkan extension PostgreSQL tambahan. Jumlah pengerjaan yang akan diperbaiki dapat dicek lebih dulu dengan `select count(*) from (select course_user_id, quiz_id from course_user_questions group by course_user_id, quiz_id having count(*) > count(distinct question_id) or count(*) > count(distinct "order")) t;`.
- [ ] Dependency baru `james-heinrich/getid3` (pembaca durasi video, tanpa extension PHP tambahan): build ulang image atau jalankan `composer install --no-dev` sesuai `composer.lock`.
- [ ] Migrasi materi dan batas upload (3 migrasi `2026_11_12_*`): kolom `course_user_contents.is_done`/`is_done_at` (konten yang sudah `is_view` diisi selesai), kolom batas upload di `apps` (kosong = default 50 MB + semua tipe), dan kolom `duration_video` di `contents` serta `course_user_contents`. Backup database dulu.
- [ ] Setelah migrasi (dan setelah `content:make-private` bila dijalankan), isi durasi video lama: `php artisan content:video-duration`. Aman dijalankan ulang; video yang durasinya tidak terbaca dilaporkan dan hanya memakai syarat 90% di player sampai di-upload ulang.
- [ ] Materi private: setelah backup folder `storage/`, jalankan `php artisan content:make-private` (laporan saja), lalu `php artisan content:make-private --force` untuk memindahkan file dari `storage/app/public/course/content` ke `storage/app/course/content`. Sebelum dipindah, file lama tetap terbaca oleh aplikasi tetapi masih terbuka lewat `/storage`. File yang sudah ada di kedua lokasi dilewati dan dilaporkan.
- [ ] Upload data pribadi private: **backup folder `storage/` terlebih dahulu**, lalu jalankan `php artisan uploads:make-private` (laporan saja) dan `php artisan uploads:make-private --force` untuk memindahkan surat tugas (`letter_of_assignment/`), lampiran tiket (`ticket/fs/`), foto profil (`profile/`), dan spesimen TTD (`course/certificate/*-sign-*` serta yang dirujuk `courses.certificate_sign`) dari `storage/app/public` ke `storage/app`. Background sertifikat di folder yang sama tidak dipindah. Sebelum dipindah, file lama tetap terbaca oleh aplikasi tetapi masih terbuka lewat `/storage`. Aman dijalankan ulang; file yang sudah ada di kedua lokasi dilewati dan dilaporkan untuk dicek manual. Di Docker jalankan di service `app` (`docker compose exec app php artisan uploads:make-private --force`); service `web` hanya me-mount `storage/app/public`, sehingga file yang sudah dipindah tidak lagi dapat dilayani Nginx.
- [ ] File bank soal: setelah **backup folder `storage/`**, jalankan `php artisan questions:make-private` (laporan saja: jumlah file, ukuran, dan untuk file soal ada/tidaknya referensi di database), lalu `php artisan questions:make-private --force`. Sisa file import bank soal di `storage/app/public/import/` (file sementara berisi kunci jawaban) **dihapus**; file soal lama di `storage/app/public/course/question/` **dipindah** ke `storage/app/course/question/`. Aman dijalankan ulang; file yang sudah ada di kedua lokasi dilewati dan dilaporkan untuk dicek manual. Di Docker jalankan di service `app` (`docker compose exec app php artisan questions:make-private --force`). Verifikasi: `ls storage/app/public/import storage/app/public/course/question` kosong atau tidak ada, dan URL `/storage/import/...` serta `/storage/course/question/...` menghasilkan `404`.
- [ ] (PIC server) `APP_URL` di staging/production **harus** sama dengan domain yang dipakai users (skema dan host). Bila berbeda, viewer PDF materi menolak URL file materi dan PDF tidak tampil.
- [ ] (PIC server) Samakan batas upload web server host (Nginx `client_max_body_size` / Apache `LimitRequestBody`) dengan Nginx container (minimal 65 MB; batas PHP 64 MB). Nilainya belum diketahui; tanpa itu upload besar ditolak web server sebelum sampai ke aplikasi.
- [ ] Migrasi batas waktu ujian (`2026_11_14_000000_add_exam_deadlines_to_course_users_table`): menambah 3 kolom nullable di `course_users`, tanpa mengubah data. Ujian yang sedang berjalan mendapat batas waktu dari sisa waktunya saat dibuka lagi.
- [ ] Setelah deploy, jalankan `php artisan content:check-iframe-links` dan perbaiki materi iframe yang dilaporkan (mis. `http://` → `https://`) di Master Data; sampai diperbaiki materi tersebut tidak dimuat untuk peserta.
- [ ] Stack Docker: jalankan ulang `./build.sh` (membuat `.secrets/redis_password` dan membuat ulang container Redis tanpa mount `.env`; data Redis tetap di volume). Pasang HSTS di Apache/Nginx host yang menangani TLS (lihat [Security header](README.md#security-header)).
- [ ] Jalankan migrasi di luar jam sibuk: pembuatan index mengunci operasi tulis pada tabel yang di-index (antara lain `course_users`, `course_user_questions`, `log_activities`) selama index dibangun.
- [ ] Deskripsi pelatihan/submateri/konten/event, label soal, tiket (`description`, `respond`), dan komentar pelatihan kini ditampilkan sebagai teks (HTML di-escape). Pastikan data lama tidak berisi tag HTML, misalnya `select count(*) from courses where description ~ '<[a-zA-Z/]';` (ulangi untuk `tickets.description`, `tickets.respond`, `course_user_comments.comment`, `events.title`, dan `events.description`; untuk event cukup hitung yang belum dihapus dengan tambahan `and deleted_at is null`). Bila hasilnya 0, tidak ada perubahan tampilan.
- [ ] Pastikan `SESSION_SECURE_COOKIE=true` di staging/production (HTTPS), lalu `php artisan config:cache` dan `php artisan view:cache` bila server memakai cache.
- [ ] Migrasi `2026_11_17_000000_clear_published_at_on_sub_courses`: mengosongkan `published_at` sub pembelajaran (`courses.course_id` terisi), termasuk yang sudah dihapus. `published_at` pelatihan induk tidak diubah, dan Publish/Batal Publish sub pembelajaran kini ditolak. Pada data yang sudah bersih (staging: 0 baris) migrasi ini tidak mengubah apa pun. Jumlah baris yang dikosongkan dicatat di log aplikasi (`Cleared published_at on sub-courses`). Tidak dapat dibatalkan; ikut backup database sebelum `./migrate.sh`. (Opsional, bagi yang punya akses DB) catat jumlahnya sebelum migrasi: `SELECT COUNT(*) FROM courses WHERE course_id IS NOT NULL AND published_at IS NOT NULL;`
- [ ] Backup database, lalu jalankan migrasi: `./migrate.sh` (menampilkan SQL dan meminta konfirmasi) atau manual `php artisan migrate --pretend` lalu `php artisan migrate --force`. Setelah itu `php artisan config:cache` dan `php artisan view:cache`.
- [ ] (PIC server) **Sebelum deploy versi ini**, pastikan isian SMTP dan WatZap di Pengaturan production **kosong** atau berisi **credential hasil rotasi**: setelah deploy, isian Pengaturan (Host Mail di Pengaturan → App, API key di Pengaturan → Whatsapp) **mengalahkan** `MAIL_HOST`/`WATZAP_API_KEY` di env. Cek tanpa menampilkan nilai (hanya terisi atau tidak):
  `SELECT (host_mail IS NOT NULL AND btrim(host_mail) <> '') AS smtp_host_terisi, (user_mail IS NOT NULL AND user_mail <> '') AS smtp_user_terisi, (password_mail IS NOT NULL AND password_mail <> '') AS smtp_password_terisi, (api_key_watzap IS NOT NULL AND api_key_watzap <> '') AS watzap_api_key_terisi, (number_key_watzap IS NOT NULL AND number_key_watzap <> '') AS watzap_number_key_terisi FROM apps;`
  Bila `smtp_host_terisi` atau `watzap_api_key_terisi` bernilai `true`, konfirmasikan ke Super Admin/pemilik credential bahwa isian tersebut **hasil rotasi** dan memang ingin dipakai setelah deploy. **Bila tidak dapat dipastikan, kosongkan** sebelum deploy, lalu isi ulang lewat Pengaturan setelah deploy (dengan konfirmasi password). Mengosongkan sebelum deploy: `UPDATE apps SET host_mail = NULL, port_mail = NULL, user_mail = NULL, password_mail = NULL;` dan/atau `UPDATE apps SET api_key_watzap = NULL, number_key_watzap = NULL;`. Setelah itu hapus cache Pengaturan di **setiap** Redis yang dipakai (Upstash dan/atau lokal) tanpa menampilkan isinya: `redis-cli --scan --pattern '*settings:apps:v1'` untuk menemukan key, lalu `redis-cli DEL <key>`. Cara lain: tunggu TTL 60 menit sebelum aplikasi dibuka. `MAIL_MAILER`, `MAIL_ENCRYPTION`, dan `MAIL_FROM_*` tetap wajib di env. Catatan: dengan `WATZAP_API_KEY` dari env, nomor pengirim adalah nomor **pertama** di akun WatZap tersebut.
- [ ] (PIC server) Setelah deploy, pastikan setiap Super Admin punya email terverifikasi agar menerima notifikasi perubahan kredensial, dan opsional atur `RATE_LIMIT_CREDENTIAL_CONFIRM_PER_15_MINUTES` (default 5) serta `MAIL_CREDENTIAL_NOTICE_TIMEOUT` (default 10 detik).
- [ ] (PIC server) Migrasi `2026_11_19_000000_add_siasn_credentials_to_apps_table` (Pengaturan → SIASN): jalankan `./migrate.sh --status` untuk melihat migrasi yang tertunda, lalu `./migrate.sh` (atau `./migrate.sh --docker` bila aplikasi berjalan di Docker). Migrasi hanya menambah kolom `siasn_base_url`, `siasn_username`, `siasn_password` di tabel `apps`; kolom baru kosong dan tidak ada data yang diubah, sehingga `SIASN_BASE_URL`, `SIASN_USERNAME`, `SIASN_PASSWORD` di env tetap dipakai sampai Super Admin mengisi username **dan** password di Pengaturan → SIASN. Pastikan `SIASN_BASE_URL` di env memakai `https://`: login SIASN kini hanya lewat HTTPS, dan `http://` membuat cek NIP Pengawas gagal. Cek isian tanpa menampilkan nilai (hanya terisi atau tidak):
  `SELECT (siasn_base_url IS NOT NULL AND btrim(siasn_base_url) <> '') AS siasn_base_url_terisi, (siasn_username IS NOT NULL AND siasn_username <> '') AS siasn_username_terisi, (siasn_password IS NOT NULL AND siasn_password <> '') AS siasn_password_terisi FROM apps;`
  Halaman Pengaturan → SIASN juga menampilkan sumber yang dipakai ("Yang dipakai: isian di halaman ini", "Yang dipakai: environment (isian di halaman ini kosong atau tidak lengkap)", atau "Belum dikonfigurasi") dan base URL yang dipakai, tanpa username/password. Opsional: `RATE_LIMIT_SIASN_CONNECTION_TEST_PER_MINUTE` (default 5) untuk tombol **Tes koneksi**.
- [ ] Migrasi `2026_11_09_000000_encrypt_credentials_in_apps_table` mengenkripsi kredensial di tabel `apps` dengan `APP_KEY`. Jalankan dengan `APP_KEY` yang sama dengan aplikasi; jangan mengganti `APP_KEY` sesudahnya tanpa mengisi ulang API key WatZap dan password SMTP di Pengaturan.
- [ ] Retensi file storage (lihat [Retensi file storage](README.md#retensi-file-storage)): (1) **backup folder `storage/`** terlebih dahulu; (2) jalankan migrasi `2026_11_15_000000_create_quarantined_files_table`; (3) `php artisan storage:orphans` lalu tinjau laporannya, kemudian `php artisan storage:orphans --force`; (4) `php artisan files:purge-deleted` lalu tinjau laporannya, kemudian `php artisan files:purge-deleted --force`. Pembersihan harian otomatis mulai berjalan pada kunjungan pertama landing/login setelah deploy, jadi lakukan langkah ini **sebelum** aplikasi dibuka, atau setel `FILE_PURGE_AFTER_DAYS` lebih besar sampai backup selesai.
- [ ] Isi `FILE_PURGE_AFTER_DAYS` dan `LOG_DAILY_DAYS` di `.env` bila tidak memakai default 30, lalu `php artisan config:cache`.
- [ ] Pelatihan yang sudah publish tetapi belum punya spesimen TTD (atau filenya hilang) kini tidak dapat diunduh sertifikatnya oleh peserta. Cek penanda **Sertifikat belum lengkap** di Master Data → Pelatihan dan lengkapi di menu Sertifikat.
- [ ] Unduh sertifikat (`mycourse/certificate`) kini hanya memberikan PDF bila pendaftaran berstatus `Selesai` **dan** nomor sertifikat sudah terbit (keduanya diisi bersamaan oleh form feedback); selain itu peserta maupun Admin/Super Admin dikembalikan dengan pesan "Sertifikat belum terbit. Selesaikan pembelajaran dan isi feedback terlebih dahulu.". Sebelum deploy, pastikan tidak ada data lama yang keluar dari pola tersebut. Query di bawah memakai kondisi yang sama dengan aplikasi (nomor kosong atau berisi spasi juga dihitung belum terbit). **Jalankan di setiap lingkungan tujuan**; kedua query harus bernilai `0`. (Catatan: di staging, 21 Nov 2026, versi awal kedua query yang hanya memeriksa `IS NULL` bernilai `0`; hasil itu tidak menggantikan pemeriksaan di lingkungan lain.)
  `SELECT COUNT(*) FROM course_users WHERE deleted_at IS NULL AND certificate = true AND (status IS DISTINCT FROM 'Selesai' OR COALESCE(TRIM(certificate_number), '') = '');` (sertifikat di menu Sertifikat Saya yang akan ditolak)
  `SELECT COUNT(*) FROM course_users WHERE deleted_at IS NULL AND status = 'Selesai' AND COALESCE(TRIM(certificate_number), '') = '';` (tombol Download Sertifikat di halaman selesai yang akan ditolak)
  Bila salah satu lebih dari `0`, **tunda deploy** dan laporkan jumlah serta ID pendaftarannya (`SELECT id, user_id, course_id, status, certificate_number FROM course_users WHERE ...` dengan kondisi yang sama) ke pemilik produk untuk diputuskan perbaikan datanya. Yang diperbaiki adalah datanya, **bukan** aturan di aplikasi. Jangan mengisi nomor sertifikat secara manual tanpa persetujuan, karena nomor diambil dari urutan tahunan `generator_certificates`.
- [ ] Migrasi `2026_11_26_000000` s.d. `2026_11_26_000200` (Post Test ulang, masa berlaku password, wajib diambil ulang): hanya menambah kolom. Data yang diisi: `quizzes.max_retry` = 2 untuk semua kuis Post Test, `course_users.post_test_max_retry` = 2 untuk semua pendaftaran utama, `users.password_changed_at` = waktu migrasi untuk semua akun. Peserta yang sedang berjalan mendapat 2 kali Post Test ulang (sebelumnya 1). Masa berlaku password tetap nonaktif (0) sampai Admin mengisinya di Pengaturan → Keamanan Akun.
- [ ] (Informasi, tidak memblokir deploy) Pelatihan **1 Materi** kini memakai aturan Lulus/Tidak Lulus yang sama dengan pelatihan > 1 Materi. Pendaftaran lama yang Post Test-nya `Tidak Lulus` tetapi sudah berstatus `Feedback` otomatis ditawari Post Test ulang/Pelatihan Ulang (tombol di Pelatihan Saya mengarah ke halaman hasil Post Test), sehingga tidak ada yang terjebak. Sertifikat yang sudah terbit tidak diubah. Jumlah pendaftaran tersebut dapat dicatat untuk informasi:
  `SELECT COUNT(*) FROM course_users cu JOIN courses c ON c.id = cu.course_id WHERE cu.course_user_id IS NULL AND cu.deleted_at IS NULL AND c.type = 'One' AND cu.status IN ('Selesai Post Test', 'Feedback') AND cu.exam_result_post = 'Tidak Lulus';`
- [ ] **Informasi SMKPO Private** (wajib, file Private lama tetap bisa dibuka publik lewat `/storage/sharing/...` sampai langkah ini selesai). Setelah migrasi:
  1. **Backup folder `storage/`** (`storage/app/public/sharing/` dan `storage/app/sharing/`).
  2. Jalankan `php artisan sharing:sync-access` (hanya laporan) dan tinjau jumlah file yang akan dipindah.
  3. Jalankan `php artisan sharing:sync-access --force` untuk memindahkan file folder Private ke disk private (`storage/app/sharing/`). Aman dijalankan ulang; file dengan isi berbeda di kedua disk dilaporkan dan tidak diubah.
  4. Verifikasi: jalankan lagi `php artisan sharing:sync-access` tanpa `--force`; hasilnya harus "Semua file Informasi SMKPO sudah berada di disk sesuai aksesnya." Bila tidak 0, tinjau log aplikasi lalu ulangi langkah 3.
  Link langsung file Private lama berhenti berfungsi setelah langkah ini (sudah disetujui). Langkah ini tidak dijalankan otomatis oleh `migrate.sh`.
- [ ] Di runtime tujuan: `php -v` minimal 8.4.27 dan `php -i | grep session.upload_progress.enabled` bernilai `Off`.

## 3. Uji setelah deploy

- [ ] Uji end-to-end di staging: registrasi WA → Email → Aktif, reset password (WA dan email), ganti nomor, verifikasi email user lama, dan unduh sertifikat.
- [ ] Uji privasi di staging (UAT): halaman S&K/Kebijakan Privasi, checkbox registrasi, persetujuan ulang setelah login, banner cookie; Manajemen User dengan akun Admin dan Super Admin (aturan role, log "Admin X sebagai Peserta Y"); Hapus + Anonimkan lalu daftar ulang dengan email/NIK/No WA yang sama; ukur durasi purge pertama setelah deploy.
- [ ] Uji hak akses (UAT): Admin tidak melihat menu **Pengaturan → App/Whatsapp/SIASN** (submenu Pengaturan di bawah Informasi SMKPO tetap ada) dan mendapat 403 di `setting/app/index`, `setting/watzap/index`, serta `setting/siasn/index`; Super Admin melihat akun Super Admin lain di Pengguna; sumber kredensial (env/Pengaturan) yang tampil di Pengaturan sesuai `.env` server; OTP WhatsApp dan email terkirim setelah migrasi enkripsi.
- [ ] Uji materi (UAT): urutan materi dan submateri tidak bisa dilewati lewat URL; video selesai setelah diputar 90% dan halamannya terbuka minimal 90% durasi (tidak bisa dipercepat dengan seek), iframe setelah durasinya, dokumen lewat **Tandai selesai & lanjut**; file materi tidak terbuka tanpa login (termasuk URL `/storage/course/content/...` setelah `content:make-private`); viewer PPT/DOC (Office Online) tetap menampilkan file lewat URL bertanda tangan 5 menit (**belum diverifikasi** di staging); tombol download/print viewer PDF tidak tampil.
- [ ] (PIC server) Sisa file lama `storage/app/public/import/*` (salinan Excel bank soal dari versi sebelumnya, berisi kunci jawaban) dihapus oleh `questions:make-private --force` (lihat butir **File bank soal** di atas), dan pastikan `/img/stamp-bpom.png` menghasilkan `404` setelah deploy.
- [ ] Uji upload data pribadi (UAT), setelah `uploads:make-private --force`: URL lama `/storage/letter_of_assignment/...`, `/storage/ticket/fs/...`, `/storage/profile/...`, dan `/storage/course/certificate/<id>-sign-...` menghasilkan `404`; tautan surat tugas di Detail/Verifikasi User terbuka untuk Admin/Super Admin; lampiran tiket terbuka untuk pembuatnya dan admin, tetapi `403` untuk peserta lain; foto profil tetap tampil di header, profil, dashboard, dan halaman pelatihan; PDF sertifikat peserta dan **Preview** sertifikat admin menampilkan tanda tangan; background sertifikat tetap tampil.
- [ ] Uji Tiket dan bank soal (UAT): Peserta mendapat `403` di `ticket/export` dan `404` saat membuka `ticket/edit?id=<tiket peserta lain>`; Admin tetap bisa **Export** dan **Ubah Status** (pilihan `OPEN`, `ON_PROCESS`, `DONE`; nilai lain yang dikirim langsung ke `ticket/update_status` ditolak); pemilik tetap bisa mengubah dan menghapus tiketnya, dan mengganti lampiran menghapus lampiran lama hanya setelah tiket tersimpan. Upload Excel bank soal (sukses dan gagal) tidak menambah file di `storage/app/public/import/`.
- [ ] Uji Batas Upload (UAT): ubah ukuran/tipe di Pengaturan → Batas Upload, lalu coba upload di Informasi SMKPO, materi, dan tiket; file di atas batas ditolak dengan pesan yang menyebut batasnya; Admin mendapat 403 di `setting/upload/index`.
- [ ] Uji keamanan login dan ujian (UAT): login salah 5 kali untuk satu akun memunculkan pesan "Terlalu banyak percobaan login" dan bisa login lagi setelah 1 menit; menu **Keluar** di layout utama, layout pembelajaran, dan halaman persetujuan S&K berfungsi; link **Atur ulang kata sandi** di halaman login tetap membuka Lupa Password (OTP); timer Pre Test/Post Test tetap berjalan saat halaman ditutup lalu dibuka lagi, dan jawaban setelah waktu habis diarahkan ke halaman hasil; feedback hanya bisa diisi setelah Post Test; registrasi Pengawas menampilkan email SIASN yang disamarkan dan akun terdaftar dengan email lengkap dari SIASN; export Excel tiket/ulasan/user dengan isian berawalan `=` tampil sebagai teks.
- [ ] Uji retensi file (UAT): hapus pelatihan/submateri/file Informasi SMKPO lalu buka URL gambar/file lamanya (`/storage/...`) → `404`; Publish pelatihan tanpa TTD ditolak dengan pesan; simpan pelatihan baru memunculkan peringatan sertifikat belum lengkap; unduh sertifikat pelatihan yang sudah dihapus tetap berhasil.
- [ ] Uji Publish (UAT): menu Master hanya menampilkan pelatihan induk dan Publish/Batal Publish berjalan seperti biasa; pesan gagal Publish untuk sub pembelajaran berjudul markup (mis. `<b>x</b>`) menampilkan judul sebagai teks. Setelah migrasi, `SELECT COUNT(*) FROM courses WHERE course_id IS NOT NULL AND published_at IS NOT NULL;` bernilai 0.
- [ ] Uji sertifikat (UAT), dengan akun Peserta lalu Admin/Super Admin: (1) pendaftaran **Selesai** dengan nomor sertifikat → tombol **Unduh sertifikat** di Pelatihan Saya, **Download Sertifikat** di halaman selesai dan di Sertifikat Saya membuka PDF bernomor; (2) buka langsung `mycourse/certificate?id=<id pendaftaran>` untuk (a) pendaftaran yang belum berstatus `Selesai` (mis. Pembelajaran/Post Test/Feedback), dan (b) pendaftaran berstatus `Selesai` tetapi `certificate_number` kosong (bila tidak ada data seperti ini, cukup andalkan test otomatis `CertificateDownloadTest`; jangan mengubah data production untuk menguji) → keduanya tidak menghasilkan PDF dan kembali dengan pesan "Sertifikat belum terbit. Selesaikan pembelajaran dan isi feedback terlebih dahulu."; (3) peserta lain membuka URL sertifikat milik orang lain → `403`.
- [ ] Uji tampilan (UAT), di lebar 1280/1024/768/390 px dan night mode: halaman lama (mis. Pengguna, form Master, Tiket, Pengaturan, Login) memakai warna primary biru, tombol Simpan/Kirim biru dan merah hanya untuk Hapus; Dashboard, Kalender Acara, Pusat Informasi, S&K, dan Kebijakan Privasi tidak berubah selain footer; footer satu baris berada di bawah layar pada halaman pendek dan tidak menutupi konten; Pelatihan Saya menampilkan tab Semua/Sedang berjalan/Selesai dengan jumlah, progres "x dari y materi selesai", dan satu tombol utama sesuai status; dialog konfirmasi kredensial menampilkan **Konfirmasi** saat menyimpan dan **Hapus isian kredensial** saat menghapus. Bila tampilan belum berubah setelah deploy, muat ulang tanpa cache (Ctrl+F5).
- [ ] Uji fitur UAT November 2026 (UAT): (1) form Kuis Post Test menampilkan **Maksimal Post Test ulang** (default 2); dengan nilai **2**: gagal ke-1 dan ke-2 menampilkan sisa kesempatan dan tombol **Post Test Ulang**, gagal ke-3 (total 3 pengerjaan) hanya menampilkan **Pelatihan Ulang**; dengan nilai **0**: gagal pertama langsung hanya **Pelatihan Ulang** (tanpa Post Test ulang); nilai tepat sama dengan Skor Minimal dinyatakan Lulus; (2) Pengaturan → **Keamanan Akun** dapat dibuka Admin dan Super Admin; dengan masa berlaku diisi, akun yang password-nya kedaluwarsa, dibuat Admin, atau di-reset Admin diarahkan ke ganti password; ujian yang sedang berjalan (waktunya belum habis) dapat diselesaikan dulu, lalu halaman hasilnya tampil dengan pengingat merah dan tombol **Ganti Password**, sedangkan tombol lain dan ujian lain diarahkan ke ganti password; (3) pelatihan dengan **Wajib diambil ulang** menampilkan badge "Wajib Diulang" dan tombol **Ambil Ulang** setelah jatuh tempo, dan sertifikat lama tetap dapat diunduh; (4) kolom dan modal **Sertifikat** di Pengguna, nomor sertifikat di Detail Monitoring, dan filter **Nomor Sertifikat** di Pemantauan Pelatihan; (5) file di folder Private tidak terbuka lewat `/storage/sharing/...` dan terbuka lewat halaman Informasi SMKPO setelah login; file folder Public tetap terbuka lewat link langsung.
- [ ] Uji pembukaan Pre Test yang sama di dua tab bersamaan di PostgreSQL staging: peserta tetap mendapat satu set soal bernomor 1..n.
- [ ] Uji verifikasi OTP paralel (dua submit kode yang sama bersamaan) di PostgreSQL staging. Hanya satu yang boleh berhasil.

## 4. SEO dan indexing (PIC server)

Aplikasi berjalan di sub-path `https://peredaranpangan.pom.go.id/pintersmkpo/`. Hanya landing page, `/syarat-ketentuan`, dan `/kebijakan-privasi` yang boleh muncul di mesin pencari. File Informasi SMKPO kategori Public (`/storage/sharing/...`) tetap dapat diunduh publik tetapi tidak boleh ter-index (file kategori Private tidak lagi tersedia di path ini setelah `sharing:sync-access --force`); perlindungannya berupa header `X-Robots-Tag` yang dipasang aplikasi. Butir di bawah ini dilakukan PIC server setelah deploy. Latar belakang teknis ada di [README](README.md#seo-dan-indexing).

Konfigurasi:

- [ ] `APP_URL` di `.env` production berisi persis `https://peredaranpangan.pom.go.id/pintersmkpo` (tanpa `/` di akhir), lalu jalankan ulang `./build.sh` (atau `php artisan config:cache` untuk deploy tanpa Docker). Canonical, Open Graph, `sitemap.xml`, dan `robots.txt` dibentuk dari nilai ini.
- [ ] Apache host **tidak** menghapus atau menimpa header dari container: tidak ada `Header unset X-Robots-Tag` atau `Header set X-Robots-Tag ...` untuk path `/pintersmkpo/`. `ProxyPass` meneruskan header respons apa adanya.
- [ ] (Hanya bila deploy tanpa Docker, Apache langsung ke `public/`) `mod_headers` aktif (`apachectl -M | grep headers`) dan vhost mengizinkan `.htaccess` (`AllowOverride FileInfo` atau `All`), karena aturan header ada di `public/.htaccess`. Bila `AllowOverride None`, tambahkan di vhost lalu reload Apache:

  ```apache
  <IfModule mod_headers.c>
      <If "%{REQUEST_URI} =~ m#/storage/sharing/# || unescape(%{THE_REQUEST}) =~ m#^[A-Z]+ [^? ]*/storage/+sharing/#">
          Header always set X-Robots-Tag "noindex, nofollow, noarchive"
      </If>
  </IfModule>
  ```

- [ ] Jangan membuka server bawaan PHP (default `CMD` image, dipakai workflow staging lama) ke internet: server itu menyajikan file `/storage` **tanpa** header `X-Robots-Tag`.

Pemeriksaan setelah deploy (ganti `<file>` dengan path file Informasi SMKPO kategori **Public** yang ada di `storage/app/public/sharing/`; tombol Unduh/Lihat kini memakai route ber-login, jadi path diambil dari server, bukan dari tombol):

- [ ] Header file Informasi SMKPO kategori Public:

  ```bash
  curl -I https://peredaranpangan.pom.go.id/pintersmkpo/storage/sharing/<file>
  ```

  Hasil harus `200` dan memuat `X-Robots-Tag: noindex, nofollow, noarchive`, **serta tetap** memuat `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Content-Security-Policy: frame-ancestors 'self'`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Strict-Transport-Security`. Bila `X-Robots-Tag` tidak ada, periksa butir Apache di atas.
- [ ] Header juga ada pada file yang **tidak ada** dan pada path ter-encode (keduanya dijawab `404`):

  ```bash
  curl -I https://peredaranpangan.pom.go.id/pintersmkpo/storage/sharing/tidak-ada.pdf
  curl -I https://peredaranpangan.pom.go.id/pintersmkpo/storage/%73haring/tidak-ada.pdf
  ```

  Keduanya harus `404` dengan `X-Robots-Tag: noindex, nofollow, noarchive` dan kelima header keamanan yang sama seperti butir sebelumnya. (Deploy tanpa Docker: kelima header keamanan berasal dari konfigurasi Apache server, bukan dari repository; yang wajib dari aplikasi adalah `X-Robots-Tag`.)
- [ ] Halaman login tidak boleh di-index, landing page boleh:

  ```bash
  curl -s https://peredaranpangan.pom.go.id/pintersmkpo/login | grep 'name="robots"'
  # harus muncul: <meta name="robots" content="noindex, nofollow">
  curl -s https://peredaranpangan.pom.go.id/pintersmkpo/ | grep -E 'canonical|og:url|name="robots"'
  # harus muncul canonical dan og:url = https://peredaranpangan.pom.go.id/pintersmkpo/ ; TIDAK boleh ada name="robots"
  ```

- [ ] Sitemap: `curl -s https://peredaranpangan.pom.go.id/pintersmkpo/sitemap.xml` berisi tepat 3 URL yang semuanya diawali `https://peredaranpangan.pom.go.id/pintersmkpo/` (landing, `syarat-ketentuan`, `kebijakan-privasi`). Bila URL tidak diawali alamat itu, perbaiki `APP_URL`.

Google Search Console:

- [ ] Tambahkan property jenis **URL-prefix** `https://peredaranpangan.pom.go.id/pintersmkpo/` (verifikasi kepemilikan sesuai pilihan yang tersedia untuk domain tersebut).
- [ ] Di menu **Sitemaps** property tersebut, kirim `https://peredaranpangan.pom.go.id/pintersmkpo/sitemap.xml` dan pastikan statusnya **Berhasil**.
- [ ] Tetap ajukan penghapusan URL spam yang masih ter-index (butir di [bagian 1](#1-checklist-keamanan-sebelum-go-live)). Bila ada file `/pintersmkpo/storage/sharing/...` yang sudah terlanjur ter-index, ajukan juga penghapusannya di menu **Removals**.

`robots.txt` domain induk:

- [ ] Crawler hanya membaca `https://peredaranpangan.pom.go.id/robots.txt` (milik domain induk, bukan aplikasi ini), jadi `robots.txt` aplikasi tidak berlaku di production. Usulkan ke pengelola domain induk agar baris berikut ditambahkan ke `robots.txt` domain induk. Bila di sana sudah ada blok `User-agent: *`, cukup tambahkan baris `Disallow` ke blok tersebut dan baris `Sitemap` di bagian mana saja. Isi yang sama dapat dilihat dengan `curl -s https://peredaranpangan.pom.go.id/pintersmkpo/robots.txt`.

  ```text
  User-agent: *
  Disallow: /pintersmkpo/storage/sharing/
  Disallow: /pintersmkpo/files/
  Disallow: /pintersmkpo/materi/
  Disallow: /pintersmkpo/register/
  Disallow: /pintersmkpo/password/

  Sitemap: https://peredaranpangan.pom.go.id/pintersmkpo/sitemap.xml
  ```

- [ ] Bila ada file `/pintersmkpo/storage/sharing/...` yang **sudah** muncul di hasil pencarian, tunda baris `Disallow: /pintersmkpo/storage/sharing/` sampai file tersebut hilang dari Search Console. Selama baris itu ada, crawler tidak membuka file sehingga tidak pernah membaca header `noindex`-nya.
