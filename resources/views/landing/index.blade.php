{{--
    Public landing page at "/".
    - Visitors: Masuk (/login) and Daftar (/register) buttons.
    - Logged-in users ($isLoggedIn): a "Ke Dashboard" button instead.
    - $statistics is null when the figures cannot be read; each figure then shows "Belum tersedia".
    - The contact section is intentionally absent until official contact details are approved.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    {{-- Marks JavaScript as available before first paint, so the mobile menu starts
         collapsed only when the toggle button can actually open it. --}}
    <script>document.documentElement.classList.add('landing-js');</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoTitle = config('app.name').' | Pembelajaran Keamanan Pangan Olahan';
        $seoDescription = config('app.name').': pembelajaran daring keamanan pangan olahan untuk Pelaku Usaha dan Pengawas, Direktorat Pengawasan Peredaran Pangan Olahan BPOM.';
        $seoUrl = \App\Support\Seo::url('');
    @endphp
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="author" content="Direktorat Pengawasan Peredaran Pangan Olahan BPOM">
    <title>{{ $seoTitle }}</title>
    {{-- Canonical and Open Graph URLs come from APP_URL (App\Support\Seo), not from the request. --}}
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ \App\Support\Seo::url('img/smkpo.png') }}">
    <meta property="og:image:alt" content="Logo {{ config('app.name') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="shortcut icon" href="{{ asset('asse/images/favicon.ico') }}">
    <link href="{{ asset('asse/vendor/unicons-2.0.1/css/unicons.css') }}" rel="stylesheet">
    <link href="{{ asset('css/landing.css') }}" rel="stylesheet">
</head>
<body class="landing">
    <a class="landing-skip" href="#konten">Langsung ke konten</a>

    <header class="landing-header">
        <div class="landing-wrap landing-header__bar">
            <a class="landing-logo" href="{{ url('/') }}">
                <img src="{{ asset('img/smkpo.png') }}" alt="{{ config('app.name') }}" height="40">
            </a>

            <button type="button" class="landing-menu-toggle" aria-expanded="false" aria-controls="landing-menu">
                <i class="uil uil-bars" aria-hidden="true"></i>
                <span class="landing-sr-only">Buka menu</span>
            </button>

            <div class="landing-menu" id="landing-menu">
                <nav class="landing-nav" aria-label="Navigasi utama">
                    <a href="#tentang">Tentang</a>
                    <a href="#pelatihan">Pelatihan</a>
                    <a href="#cara-belajar">Cara Belajar</a>
                    <a href="#faq">FAQ</a>
                </nav>
                <div class="landing-actions">
                    @if ($isLoggedIn)
                        <a class="landing-btn landing-btn--primary" href="{{ url('dashboard') }}">Ke Dashboard</a>
                    @else
                        <a class="landing-btn landing-btn--outline" href="{{ url('login') }}">Masuk</a>
                        <a class="landing-btn landing-btn--primary" href="{{ url('register') }}">Daftar</a>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <main id="konten">
        <section class="landing-hero" id="tentang">
            <div class="landing-wrap landing-hero__grid">
                <div>
                    <span class="landing-tag">Platform pembelajaran daring</span>
                    <h1>Tingkatkan pemahaman keamanan pangan olahan bersama {{ config('app.name') }}</h1>
                    <p class="landing-hero__lead">Pelatihan terstruktur untuk Pelaku Usaha dan Pengawas: materi bertahap, evaluasi, dan pemantauan progres belajar dalam satu tempat.</p>
                    <div class="landing-actions landing-actions--hero">
                        @if ($isLoggedIn)
                            <a class="landing-btn landing-btn--light" href="{{ url('dashboard') }}">Lanjutkan Belajar di Dashboard</a>
                        @else
                            <a class="landing-btn landing-btn--light" href="{{ url('register') }}">Daftar Sekarang</a>
                            <a class="landing-btn landing-btn--ghost" href="{{ url('login') }}">Sudah punya akun? Masuk</a>
                        @endif
                    </div>
                </div>
                <div class="landing-audience">
                    <h2>Untuk siapa?</h2>
                    <div class="landing-audience__item">
                        <span class="landing-audience__icon" aria-hidden="true"><i class="uil uil-store"></i></span>
                        <div>
                            <strong>Pelaku Usaha</strong>
                            <span>Pemahaman penerapan keamanan pangan olahan di tempat usaha.</span>
                        </div>
                    </div>
                    <div class="landing-audience__item">
                        <span class="landing-audience__icon" aria-hidden="true"><i class="uil uil-clipboard-notes"></i></span>
                        <div>
                            <strong>Pengawas</strong>
                            <span>Penguatan kompetensi pengawasan peredaran pangan olahan.</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-stats" aria-label="Statistik {{ config('app.name') }}">
            <div class="landing-wrap">
                <div class="landing-stats__grid">
                    @foreach ([
                        ['key' => 'active_participants', 'label' => 'Peserta Aktif', 'description' => 'Akun peserta berstatus aktif', 'icon' => 'uil-users-alt'],
                        ['key' => 'published_courses', 'label' => 'Pelatihan Tersedia', 'description' => 'Pelatihan yang sudah terbit', 'icon' => 'uil-book-open'],
                        ['key' => 'question_banks', 'label' => 'Bank Soal', 'description' => 'Kumpulan soal pelatihan dan submateri', 'icon' => 'uil-file-question-alt'],
                    ] as $figure)
                        <div class="landing-stat">
                            <i class="uil {{ $figure['icon'] }} landing-stat__icon" aria-hidden="true"></i>
                            @if (isset($statistics[$figure['key']]))
                                <div class="landing-stat__number">{{ number_format((int) $statistics[$figure['key']], 0, ',', '.') }}</div>
                            @else
                                <div class="landing-stat__number landing-stat__number--empty">Belum tersedia</div>
                            @endif
                            <div class="landing-stat__label">{{ $figure['label'] }}</div>
                            <div class="landing-stat__description">{{ $figure['description'] }}</div>
                        </div>
                    @endforeach
                </div>
                @if ($updatedAt)
                    <p class="landing-stats__updated">Diperbarui: {{ $updatedAt }}</p>
                @endif
            </div>
        </section>

        <section class="landing-section" id="pelatihan">
            <div class="landing-wrap">
                <h2 class="landing-section__title">Pelatihan Tersedia</h2>
                <p class="landing-section__subtitle">Materi dan evaluasi dapat diakses setelah masuk.</p>

                @if (count($featuredCourses) > 0)
                    <div class="landing-courses">
                        @foreach ($featuredCourses as $course)
                            <article class="landing-course">
                                <div class="landing-course__cover">
                                    <img src="{{ $course['image'] ? url('storage/'.$course['image']) : asset('img/default_image.png') }}" data-fallback-src="{{ asset('img/default_image.png') }}" alt="" loading="lazy" width="480" height="270">
                                </div>
                                <div class="landing-course__body">
                                    @if ($course['category'])
                                        <span class="landing-chip">{{ $course['category'] }}</span>
                                    @endif
                                    <h3>{{ $course['title'] }}</h3>
                                    @if ($course['summary'] !== '')
                                        <p>{{ $course['summary'] }}</p>
                                    @endif
                                    @if ($course['lesson_hours'])
                                        <span class="landing-course__meta"><i class="uil uil-clock" aria-hidden="true"></i> {{ $course['lesson_hours'] }} Jam Pelajaran</span>
                                    @endif
                                    @if ($isLoggedIn)
                                        <a class="landing-btn landing-btn--outline landing-btn--block" href="{{ url('course/list') }}">Lihat di Katalog</a>
                                    @else
                                        <a class="landing-btn landing-btn--outline landing-btn--block" href="{{ url('login') }}">Masuk untuk mengikuti</a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="landing-empty">Daftar pelatihan belum dapat ditampilkan saat ini. Silakan masuk untuk melihat katalog pelatihan.</p>
                @endif
            </div>
        </section>

        <section class="landing-section landing-section--soft" id="cara-belajar">
            <div class="landing-wrap">
                <h2 class="landing-section__title">Cara Belajar</h2>
                <p class="landing-section__subtitle">Empat langkah dari pendaftaran sampai menyelesaikan pelatihan.</p>
                <ol class="landing-steps">
                    <li class="landing-step">
                        <strong>Daftar &amp; verifikasi</strong>
                        <span>Buat akun, unggah Surat Penugasan, lalu verifikasi akun dengan kode OTP.</span>
                    </li>
                    <li class="landing-step">
                        <strong>Pilih pelatihan</strong>
                        <span>Telusuri pelatihan yang sudah terbit dan mulai belajar.</span>
                    </li>
                    <li class="landing-step">
                        <strong>Ikuti materi &amp; evaluasi</strong>
                        <span>Pelajari materi secara berurutan, lalu kerjakan kuis dan evaluasi.</span>
                    </li>
                    <li class="landing-step">
                        <strong>Isi feedback &amp; sertifikat</strong>
                        <span>Isi feedback, lalu akses sertifikat sesuai ketentuan pelatihan.</span>
                    </li>
                </ol>
            </div>
        </section>

        <section class="landing-section" id="faq">
            <div class="landing-wrap landing-wrap--narrow">
                <h2 class="landing-section__title">Pertanyaan Umum</h2>
                <details class="landing-faq" open>
                    <summary>Apa yang dibutuhkan untuk mendaftar?</summary>
                    <p>Data diri dan Surat Penugasan yang diunggah pada formulir pendaftaran.</p>
                </details>
                <details class="landing-faq">
                    <summary>Bagaimana akun saya diverifikasi?</summary>
                    <p>Melalui kode OTP yang dikirim ke nomor WhatsApp saat pendaftaran, lalu verifikasi email bila layanan email sedang aktif.</p>
                </details>
                <details class="landing-faq">
                    <summary>Apakah materi bisa dibuka tanpa akun?</summary>
                    <p>Tidak. Materi, kuis, dan evaluasi hanya dapat diakses setelah masuk ke akun.</p>
                </details>
                <details class="landing-faq">
                    <summary>Bagaimana jika saya lupa kata sandi?</summary>
                    <p>Gunakan tautan "Atur ulang kata sandi" di halaman masuk. Kode OTP akan dikirim untuk membuat kata sandi baru.</p>
                </details>

                <div class="landing-cta">
                    <h2>Siap mulai belajar?</h2>
                    <div class="landing-actions">
                        @if ($isLoggedIn)
                            <a class="landing-btn landing-btn--light" href="{{ url('dashboard') }}">Ke Dashboard</a>
                        @else
                            <a class="landing-btn landing-btn--light" href="{{ url('register') }}">Daftar Sekarang</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-wrap landing-footer__bar">
            <span>&copy; {{ date('Y') }} Direktorat Pengawasan Peredaran Pangan Olahan BPOM</span>
            <span>
                <a href="{{ url('syarat-ketentuan') }}">Syarat &amp; Ketentuan</a>
                &middot;
                <a href="{{ url('kebijakan-privasi') }}">Kebijakan Privasi</a>
            </span>
        </div>
    </footer>

    <script src="{{ asset('js/landing.js') }}"></script>
    @include('partials.cookie_notice')
</body>
</html>
