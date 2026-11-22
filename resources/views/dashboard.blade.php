@extends('layouts.app')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('title', 'Dashboard')

@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $lastCourse = $data['last_course']->first();
    $newSince = now()->subDays(4);
    $ago = fn ($date) => \Carbon\Carbon::parse($date)->locale('id')->diffForHumans();
@endphp

@section('content')
    @include('partials.verify_email_banner')
    <div class="row">
        @include('layouts.notification')
    </div>
    <div class="row dsb">
        <div class="col-xl-8 col-lg-8">
            {{-- Hero --}}
            <section class="dsb-hero mt-4" aria-labelledby="dsb-hero-name">
                <p class="dsb-hero__greet">{{ $greeting }},</p>
                <h2 class="dsb-hero__name" id="dsb-hero-name">{{ session('name') }}</h2>
                <p class="dsb-hero__lead">
                    {{ $lastCourse ? 'Ayo lanjutkan pembelajaran Anda hari ini.' : 'Mulai pembelajaran pertama Anda hari ini.' }}
                </p>
                <div class="dsb-hero__actions">
                    @if ($lastCourse)
                        <a href="{{ url('mycourse/start?id=' . $lastCourse->id) }}" class="dsb-btn dsb-btn--light">Lanjutkan belajar</a>
                        <a href="{{ url('course/list') }}" class="dsb-btn dsb-btn--outline-light">Jelajahi pembelajaran</a>
                    @else
                        <a href="{{ url('course/list') }}" class="dsb-btn dsb-btn--light">Jelajahi pembelajaran</a>
                    @endif
                </div>
                @if ($lastCourse)
                    @php($heroProgress = $data['progress'][$lastCourse->id] ?? null)
                    <div class="dsb-hero__last">
                        <span>Pembelajaran terakhir:</span> <strong>{{ $lastCourse->title }}</strong>
                        @if ($heroProgress && $heroProgress['total'] > 0)
                            <div class="dsb-progress dsb-progress--light" role="progressbar" aria-valuenow="{{ $heroProgress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres materi">
                                <div class="dsb-progress__bar" style="width: {{ $heroProgress['percent'] }}%"></div>
                            </div>
                            <small>{{ $heroProgress['done'] }} dari {{ $heroProgress['total'] }} materi selesai</small>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Pending feedback (non-blocking) --}}
            @if (!empty($data['feeback']))
                <div class="dsb-alert mt-3" role="status">
                    <span class="dsb-alert__icon" aria-hidden="true"><i class="uil uil-exclamation-triangle"></i></span>
                    <div class="dsb-alert__body">
                        <strong>{{ $data['feedback_count'] }} pembelajaran menunggu feedback Anda.</strong>
                        <span>Feedback wajib diisi untuk mendapatkan sertifikat.</span>
                    </div>
                    <a href="{{ url('mycourse/survey?id=' . $data['feeback']->id) }}" class="dsb-btn dsb-btn--warning">Isi feedback</a>
                </div>
            @endif

            {{-- Summary --}}
            <div class="dsb-stats mt-3">
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-books"></i></span>
                    <span class="dsb-stat__label">Pembelajaran tersedia</span>
                    <span class="dsb-stat__value">{{ $data['total_course'] }}</span>
                    @if ($data['total_course_new'] > 0)
                        <span class="dsb-stat__delta">+{{ $data['total_course_new'] }} baru</span>
                    @endif
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-play-circle"></i></span>
                    <span class="dsb-stat__label">Pembelajaran saya</span>
                    <span class="dsb-stat__value">{{ $data['total_mycourse'] }}</span>
                    @if ($data['total_mycourse_new'] > 0)
                        <span class="dsb-stat__delta">+{{ $data['total_mycourse_new'] }} baru</span>
                    @endif
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-award"></i></span>
                    <span class="dsb-stat__label">Sertifikat saya</span>
                    <span class="dsb-stat__value">{{ $data['total_my_certificate'] }}</span>
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-comment-alt-edit"></i></span>
                    <span class="dsb-stat__label">Ulasan diberikan</span>
                    <span class="dsb-stat__value">{{ $data['total_review'] }}</span>
                </div>
            </div>

            {{-- Continue learning --}}
            <section class="mt-4" aria-labelledby="dsb-continue-title">
                <div class="dsb-section__head">
                    <h3 class="dsb-section__title" id="dsb-continue-title">Lanjutkan belajar</h3>
                    <a href="{{ url('mycourse/index') }}" class="dsb-link">Lihat semua</a>
                </div>
                @if ($data['last_course']->isEmpty())
                    <div class="dsb-empty">
                        <i class="uil uil-book-open" aria-hidden="true"></i>
                        <p><strong>Anda belum mengikuti pembelajaran.</strong><br>Pilih pembelajaran dari katalog untuk mulai belajar.</p>
                        <a href="{{ url('course/list') }}" class="dsb-btn dsb-btn--primary">Jelajahi pembelajaran</a>
                    </div>
                @else
                    <div class="dsb-grid">
                        @foreach ($data['last_course'] as $item)
                            @php($progress = $data['progress'][$item->id] ?? null)
                            <a href="{{ url('mycourse/start?id=' . $item->id) }}" class="dsb-course">
                                <div class="dsb-course__media">
                                    @if ($item->image)
                                        <img src="{{ url('storage/' . $item->image) }}" alt="" loading="lazy">
                                    @endif
                                    @if ($item->category)
                                        <span class="dsb-chip">{{ $item->category }}</span>
                                    @endif
                                </div>
                                <div class="dsb-course__body">
                                    <h4 class="dsb-course__title">{{ $item->title }}</h4>
                                    <p class="dsb-course__meta">Diikuti {{ $ago($item->created_at) }}</p>
                                    @if ($progress && $progress['total'] > 0)
                                        <div class="dsb-progress" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres materi">
                                            <div class="dsb-progress__bar" style="width: {{ $progress['percent'] }}%"></div>
                                        </div>
                                        <p class="dsb-course__meta mb-0">{{ $progress['done'] }} dari {{ $progress['total'] }} materi selesai</p>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- New courses --}}
            <section class="mt-4" aria-labelledby="dsb-new-title">
                <div class="dsb-section__head">
                    <h3 class="dsb-section__title" id="dsb-new-title">Pembelajaran baru</h3>
                    <a href="{{ url('course/list') }}" class="dsb-link">Lihat semua</a>
                </div>
                @if ($data['new_course']->isEmpty())
                    <div class="dsb-empty">
                        <i class="uil uil-books" aria-hidden="true"></i>
                        <p><strong>Belum ada pembelajaran yang tersedia.</strong><br>Pembelajaran baru akan tampil di sini setelah diterbitkan.</p>
                    </div>
                @else
                    <div class="dsb-grid">
                        @foreach ($data['new_course'] as $item)
                            <a href="{{ url('course/view?id=' . $item->id) }}" class="dsb-course">
                                <div class="dsb-course__media">
                                    @if ($item->image)
                                        <img src="{{ url('storage/' . $item->image) }}" alt="" loading="lazy">
                                    @endif
                                    @if ($item->category)
                                        <span class="dsb-chip">{{ $item->category }}</span>
                                    @endif
                                    @if ($item->created_at && \Carbon\Carbon::parse($item->created_at)->gt($newSince))
                                        <span class="dsb-chip dsb-chip--new">Baru</span>
                                    @endif
                                </div>
                                <div class="dsb-course__body">
                                    <h4 class="dsb-course__title">{{ $item->title }}</h4>
                                    <p class="dsb-course__desc">{!! nl2br(e($item->description)) !!}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="col-xl-4 col-lg-4">
            {{-- Profile --}}
            <section class="dsb-card dsb-profile mt-4" aria-label="Profil">
                <div class="dsb-profile__head">
                    <a href="{{ url('profile/index') }}"><img class="dsb-profile__avatar" src="{{ getProfilePhotoPath() }}" alt=""></a>
                    <div class="dsb-profile__id">
                        <a href="{{ url('profile/index') }}" class="dsb-profile__name">{{ session('name') }}</a>
                        @if ($data['phone_verified'])
                            <span class="dsb-badge dsb-badge--success" title="Nomor WhatsApp terverifikasi">Terverifikasi</span>
                        @endif
                        @if (session('position'))
                            <div class="dsb-profile__position">{{ session('position') }}</div>
                        @endif
                    </div>
                </div>
                <div class="dsb-profile__stats">
                    <div><strong>{{ $data['total_mycourse'] }}</strong><span>Pembelajaran</span></div>
                    <div><strong>{{ $data['total_review'] }}</strong><span>Ulasan</span></div>
                    <div><strong>{{ $data['total_my_certificate'] }}</strong><span>Sertifikat</span></div>
                </div>
                <a href="{{ url('profile/index') }}" class="dsb-link d-inline-block mt-3">Lihat profil</a>
            </section>

            {{-- Leaderboard --}}
            @include('partials.dashboard.leaderboard_card')
        </div>
    </div>
@endsection

@section('css')
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
@endsection
