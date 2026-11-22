@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
<div class="dsb mc">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-book-alt" aria-hidden="true"></i> Pelatihan</h2>
            <p class="thm-page-header__subtitle">Pilih pelatihan keamanan pangan olahan yang ingin Anda ikuti.</p>
        </div>
    </div>

    <div class="row">@include('layouts.notification')</div>

    <form class="dsb-card mc-filter" method="GET" action="{{ url('course/list') }}" role="search">
        <div class="mc-search">
            <label for="course-q" class="sr-only">Cari pelatihan</label>
            <i class="uil uil-search" aria-hidden="true"></i>
            <input type="search" id="course-q" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari judul, deskripsi, atau kategori" autocomplete="off">
        </div>
        <button type="submit" class="dsb-btn dsb-btn--primary">Cari</button>
        @if (!is_null($q))
            <a href="{{ url('course/list') }}" class="dsb-btn mc-btn-soft">Reset</a>
        @endif
    </form>

    @if ($items->isEmpty())
        <div class="dsb-card">
            <div class="thm-empty">
                @if (!is_null($q))
                    <i class="uil uil-search-alt thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Tidak ada pelatihan yang cocok</p>
                    <p class="thm-empty__text">Tidak ada pelatihan untuk pencarian "{{ $q }}".</p>
                    <div class="thm-empty__action"><a href="{{ url('course/list') }}" class="dsb-btn mc-btn-soft">Tampilkan semua pelatihan</a></div>
                @else
                    <i class="uil uil-book-open thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Belum ada pelatihan</p>
                    <p class="thm-empty__text">Pelatihan akan tampil di sini setelah diterbitkan oleh Admin.</p>
                @endif
            </div>
        </div>
    @else
        <div class="dsb-grid mc-grid-4">
            @foreach ($items as $item)
                @php($cu = $enrolments[$item->id] ?? null)
                @php($rating = rateCourse($item->id, true))
                <article class="mc-card">
                    {{-- Decorative duplicate of the title link; category and status are repeated as text below the title. --}}
                    <a href="{{ url('course/view?id='.$item->id) }}" class="dsb-course__media" tabindex="-1" aria-hidden="true">
                        @if ($item->image)
                            <img src="{{ url('storage/'.$item->image) }}" alt="" loading="lazy">
                        @endif
                        @if ($item->category)
                            <span class="dsb-chip">{{ $item->category }}</span>
                        @endif
                        @if ($cu)
                            <span class="thm-badge {{ $cu->status === 'Selesai' ? 'thm-badge--success' : 'mc-badge-enrolled' }} mc-status">{{ $cu->status === 'Selesai' ? 'Selesai' : 'Terdaftar' }}</span>
                        @elseif (getDiffInDays($item->created_at) <= 3)
                            <span class="dsb-chip dsb-chip--new">Baru</span>
                        @endif
                    </a>
                    <div class="dsb-course__body">
                        <h3 class="dsb-course__title"><a href="{{ url('course/view?id='.$item->id) }}">{{ $item->title }}</a></h3>
                        <p class="sr-only">@if ($item->category)Kategori: {{ $item->category }}. @endif @if ($cu)Status: {{ $cu->status === 'Selesai' ? 'Selesai' : 'Terdaftar' }}.@endif</p>
                        <ul class="mc-meta">
                            <li><i class="uil uil-users-alt" aria-hidden="true"></i> {{ countCourseUser($item->id) }} peserta</li>
                            @if ($rating !== '')
                                <li><i class="uil uil-star" aria-hidden="true"></i> <span class="sr-only">Rating</span> {{ str_replace('.', ',', number_format((float) $rating, 1)) }}</li>
                            @endif
                        </ul>
                        <div class="mc-foot">
                            <span class="mc-foot__note">{{ shortRelativeTime($item->created_at) }}</span>
                            @if ($cu)
                                <a href="{{ url('course/add?id='.getEncryptId($item->id)) }}" class="dsb-btn mc-btn-soft">{{ $cu->status === 'Selesai' ? 'Lihat hasil' : 'Lanjutkan' }}</a>
                            @else
                                <a href="{{ url('course/view?id='.$item->id) }}" class="dsb-btn mc-btn--primary">Detail</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $items->links('modules.management.user.pagination') }}</div>
    @endif
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
