@extends('layouts.app')
{{-- Redesigned page: keep it out of the global theme layer (public/css/theme.css). --}}
@section('redesigned', 'true')

@section('title', 'Dashboard')

@php
    $num = fn ($value) => number_format((int) $value, 0, ',', '.');
    $years = array_values(array_filter($year, fn ($item) => $item !== 'All'));
    $yearLabel = $year_filter === 'All' ? 'Semua tahun' : 'Dibuat tahun ' . $year_filter;
    $popularMax = max(1, (int) $data['popular_course']->max('participants'));
@endphp

@section('content')
    <div class="row">
        @include('layouts.notification')
    </div>
    <div class="row dsb dsb-admin">
        <div class="col-12">
            {{-- Header + year filter --}}
            <div class="dsb-page-head mt-4">
                <div class="dsb-page-head__text">
                    <h2 class="dsb-page-head__title">Dashboard</h2>
                    <p class="dsb-page-head__sub">Ringkasan {{ config('app.name') }}</p>
                </div>
                <form action="{{ url('dashboard') }}" method="get" class="dsb-filter" role="search" aria-label="Filter tahun">
                    <label for="dsb-year" class="dsb-filter__label">Tahun dibuat</label>
                    <select id="dsb-year" name="year" class="dsb-select">
                        <option value="All" {{ $year_filter === 'All' ? 'selected' : '' }}>Semua tahun</option>
                        @foreach ($years as $item)
                            <option value="{{ $item }}" {{ (string) $item === (string) $year_filter ? 'selected' : '' }}>{{ $item }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="dsb-btn dsb-btn--primary">Terapkan</button>
                </form>
            </div>

            {{-- Summary --}}
            <div class="dsb-stats mt-3">
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-books"></i></span>
                    <span class="dsb-stat__label">Pembelajaran tersedia</span>
                    <span class="dsb-stat__value">{{ $num($data['total_course']) }}</span>
                    @if ($data['total_course_new'] > 0)
                        <span class="dsb-stat__delta">+{{ $num($data['total_course_new']) }} baru</span>
                    @endif
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-users-alt"></i></span>
                    <span class="dsb-stat__label">Pengguna aktif</span>
                    <span class="dsb-stat__value">{{ $num($data['total_user']) }}</span>
                    <span class="dsb-stat__hint">Akun berstatus Aktif</span>
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-award"></i></span>
                    <span class="dsb-stat__label">Sertifikat terbit</span>
                    <span class="dsb-stat__value">{{ $num($data['total_certificate']) }}</span>
                    <span class="dsb-stat__hint">Total sertifikat</span>
                </div>
                <div class="dsb-stat">
                    <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-eye"></i></span>
                    <span class="dsb-stat__label">Pengunjung hari ini</span>
                    <span class="dsb-stat__value">{{ $num($data['visit_now']) }}</span>
                    <span class="dsb-stat__hint">Bulan ini {{ $num($data['visit_month']) }}</span>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-8">
            {{-- Learning effectiveness --}}
            <section class="dsb-card mt-4" aria-labelledby="dsb-effect-title">
                <h3 class="dsb-section__title" id="dsb-effect-title">Efektivitas pembelajaran</h3>
                <p class="dsb-section__sub">Rata-rata nilai pre-test dan post-test peserta yang sudah selesai, per pembelajaran · {{ $yearLabel }}</p>
                @if ($data['all_course']->isEmpty())
                    <div class="dsb-empty">
                        <i class="uil uil-chart-bar" aria-hidden="true"></i>
                        @if ($year_filter === 'All')
                            <p><strong>Belum ada pembelajaran yang diterbitkan.</strong><br>Data efektivitas akan tampil setelah ada pembelajaran terbit.</p>
                        @else
                            <p><strong>Tidak ada pembelajaran terbit yang dibuat tahun {{ $year_filter }}.</strong><br>Pilih tahun lain atau "Semua tahun".</p>
                        @endif
                    </div>
                @else
                    <ul class="dsb-legend" aria-label="Keterangan grafik">
                        <li><span class="dsb-legend__swatch dsb-legend__swatch--pre"></span>Pre-test</li>
                        <li><span class="dsb-legend__swatch dsb-legend__swatch--post"></span>Post-test</li>
                    </ul>
                    <table class="dsb-table">
                        <thead>
                            <tr>
                                <th scope="col" class="dsb-table__no">#</th>
                                <th scope="col">Pembelajaran</th>
                                <th scope="col" class="dsb-table__num">Peserta terdaftar</th>
                                <th scope="col" class="dsb-table__score">Nilai rata-rata</th>
                                <th scope="col">Peningkatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['all_course'] as $key => $item)
                                @include('partials.dashboard.effectiveness_row', [
                                    'no' => $key + 1,
                                    'title' => $item->title,
                                    'participants' => countCourseUser($item->id, 'course'),
                                    'effectiveness' => learningEffectiveness($item->id),
                                ])
                            @endforeach
                        </tbody>
                    </table>
                    @include('partials.dashboard.effectiveness_note')
                @endif
            </section>

            {{-- Popular users --}}
            <section class="dsb-card mt-4" aria-labelledby="dsb-users-title">
                <h3 class="dsb-section__title" id="dsb-users-title">Pengguna populer</h3>
                <p class="dsb-section__sub">Pengguna dengan pembelajaran terbanyak yang diikuti (5 teratas).</p>
                @if ($data['user_course']->isEmpty())
                    <div class="dsb-empty dsb-empty--compact">
                        <i class="uil uil-users-alt" aria-hidden="true"></i>
                        <p>Belum ada pengguna yang mengikuti pembelajaran.</p>
                    </div>
                @else
                    <ol class="dsb-rank">
                        @foreach ($data['user_course'] as $key => $item)
                            <li class="dsb-rank__item">
                                <span class="dsb-rank__no">{{ $key + 1 }}</span>
                                <img class="dsb-rank__avatar" src="{{ getProfilePhotoPath($item) }}" alt="" loading="lazy">
                                <div class="dsb-rank__body">
                                    <div class="dsb-rank__name">{{ $item->name }}</div>
                                    <div class="dsb-rank__meta">{{ $item->position ?: '-' }}</div>
                                </div>
                                <div class="dsb-rank__stat">
                                    <strong>{{ $num($item->courses) }}</strong> pembelajaran
                                    <span>{{ $num($item->reviews) }} ulasan</span>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="col-xl-4 col-lg-4">
            {{-- Visitors --}}
            <section class="dsb-card mt-4" aria-labelledby="dsb-visit-title">
                <h3 class="dsb-section__title" id="dsb-visit-title">Pengunjung</h3>
                <p class="dsb-section__sub">Statistik kunjungan {{ config('app.name') }}</p>
                <dl class="dsb-kv">
                    <div><dt>Hari ini</dt><dd>{{ $num($data['visit_now']) }}</dd></div>
                    <div><dt>Bulan ini</dt><dd>{{ $num($data['visit_month']) }}</dd></div>
                    <div><dt>Total</dt><dd>{{ $num($data['visit_all']) }}</dd></div>
                </dl>
            </section>

            {{-- Popular courses --}}
            <section class="dsb-card mt-4" aria-labelledby="dsb-popular-title">
                <div class="dsb-section__head mb-0">
                    <h3 class="dsb-section__title" id="dsb-popular-title">Pembelajaran populer</h3>
                    <a href="{{ url('course/list') }}" class="dsb-link">Lihat semua</a>
                </div>
                <p class="dsb-section__sub">Jumlah peserta (5 teratas) · {{ $yearLabel }}</p>
                @if ($data['popular_course']->isEmpty())
                    <div class="dsb-empty dsb-empty--compact">
                        <i class="uil uil-chart-bar" aria-hidden="true"></i>
                        <p>{{ $year_filter === 'All' ? 'Belum ada peserta pada pembelajaran mana pun.' : 'Belum ada peserta pada pembelajaran yang dibuat tahun ' . $year_filter . '.' }}</p>
                    </div>
                @else
                    <ol class="dsb-hbars">
                        @foreach ($data['popular_course'] as $key => $item)
                            <li class="dsb-hbars__item">
                                <div class="dsb-hbars__head">
                                    <a href="{{ url('course/view?id=' . $item->id) }}" class="dsb-hbars__title">{{ $item->title }}</a>
                                    <span class="dsb-hbars__value">{{ $num($item->participants) }} peserta</span>
                                </div>
                                <span class="dsb-hbars__track" aria-hidden="true"><span class="dsb-hbars__bar {{ $key === 0 ? 'dsb-hbars__bar--top' : '' }}" style="width: {{ round($item->participants / $popularMax * 100, 1) }}%"></span></span>
                                @if ($item->category)
                                    <span class="dsb-hbars__meta">{{ $item->category }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Leaderboard (same component as the participant dashboard) --}}
            @include('partials.dashboard.leaderboard_card')
        </div>
    </div>
@endsection

@section('css')
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
@endsection
