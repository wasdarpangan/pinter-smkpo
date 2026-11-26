@extends('layouts.app')

@section('title', 'Pelatihan Saya')

@section('content')
@php($tabUrl = fn ($key) => rtrim(url('mycourse/index').'?'.http_build_query(array_filter(['tab' => $key === \App\Support\MyCourseCard::TAB_ALL ? null : $key, 'q' => $q], fn ($v) => $v !== null && $v !== '')), '?'))
<div class="dsb mc">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-book-alt" aria-hidden="true"></i> Pelatihan Saya</h2>
            <p class="thm-page-header__subtitle">Lanjutkan pembelajaran Anda dan unduh sertifikat yang sudah terbit.</p>
        </div>
        @if ($hasAny)
            <form class="mc-search" method="GET" action="{{ url('mycourse/index') }}" role="search">
                @if ($tab !== \App\Support\MyCourseCard::TAB_ALL)
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                <label for="mc-q" class="sr-only">Cari pelatihan</label>
                <i class="uil uil-search" aria-hidden="true"></i>
                <input type="search" id="mc-q" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari judul, deskripsi, atau kategori" autocomplete="off">
            </form>
        @endif
    </div>

    <div class="row">@include('layouts.notification')</div>

    @if ($hasAny)
        <nav aria-label="Filter status pelatihan">
            <ul class="mc-tabs">
                @foreach (\App\Support\MyCourseCard::TABS as $key => $label)
                    <li>
                        <a href="{{ $tabUrl($key) }}" class="{{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                            {{ $label }}<span class="mc-count">{{ $counts[$key] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    @if ($items->isEmpty())
        <div class="dsb-card">
            <div class="thm-empty">
                @if ($hasAny)
                    <i class="uil uil-search-alt thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Tidak ada pelatihan yang cocok</p>
                    <p class="thm-empty__text">
                        @if (!is_null($q))
                            Tidak ada pelatihan untuk pencarian "{{ $q }}" di tab {{ \App\Support\MyCourseCard::TABS[$tab] }}.
                        @else
                            Belum ada pelatihan di tab {{ \App\Support\MyCourseCard::TABS[$tab] }}.
                        @endif
                    </p>
                    <div class="thm-empty__action"><a href="{{ url('mycourse/index') }}" class="dsb-btn mc-btn-soft">Tampilkan semua pelatihan</a></div>
                @else
                    <i class="uil uil-book-open thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Anda belum mengikuti pelatihan</p>
                    <p class="thm-empty__text">Pilih pelatihan dari katalog untuk mulai belajar.</p>
                    <div class="thm-empty__action"><a href="{{ url('course/list') }}" class="dsb-btn dsb-btn--primary">Jelajahi pelatihan</a></div>
                @endif
            </div>
        </div>
    @else
        <div class="dsb-grid">
            @foreach ($items as $item)
                @php($badge = \App\Support\MyCourseCard::badge($item->status))
                @php($rc = $recert[$item->id] ?? ['due' => false, 'can_retake' => false])
                @if ($rc['due'])
                    @php($badge = ['label' => \App\Services\Learning\Recertification::LABEL_DUE, 'tone' => 'warning'])
                @endif
                @php($action = \App\Support\MyCourseCard::action($item->id, $item->status, $item->certificate_number))
                @php($p = $progress[$item->id] ?? null)
                <article class="mc-card">
                    {{-- Decorative duplicate of the title link; category and status are repeated as text below the title. --}}
                    <a href="{{ url('mycourse/start?id='.$item->id) }}" class="dsb-course__media" tabindex="-1" aria-hidden="true">
                        @if ($item->image)
                            <img src="{{ url('storage/'.$item->image) }}" alt="" loading="lazy">
                        @endif
                        @if ($item->category)
                            <span class="dsb-chip">{{ $item->category }}</span>
                        @endif
                        <span class="thm-badge thm-badge--{{ $badge['tone'] }} mc-status">{{ $badge['label'] }}</span>
                    </a>
                    <div class="dsb-course__body">
                        @if (is_null($item->published_at))
                            {{-- Unpublished after enrolment: still open to the participant, no longer in the catalogue. --}}
                            <span class="thm-badge thm-badge--neutral mc-unpub" title="Pelatihan ini tidak lagi tampil di katalog, tetapi tetap dapat Anda lanjutkan.">Tidak lagi diterbitkan</span>
                        @endif
                        <h3 class="dsb-course__title"><a href="{{ url('mycourse/start?id='.$item->id) }}">{{ $item->title }}</a></h3>
                        {{-- The image area (category chip, status badge) is hidden from assistive technology; read both here. --}}
                        <p class="sr-only">@if ($item->category)Kategori: {{ $item->category }}. @endif Status: {{ $badge['label'] }}.</p>
                        <p class="dsb-course__meta">Diikuti {{ shortRelativeTime($item->created_at) }}</p>
                        @if ($item->description)
                            <p class="dsb-course__desc">{!! nl2br(e($item->description)) !!}</p>
                        @endif
                        @if ($p && $p['total'] > 0)
                            <div class="mc-prog">
                                <div class="dsb-progress" role="progressbar" aria-valuenow="{{ $p['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres {{ $item->title }}">
                                    <div class="dsb-progress__bar" style="width: {{ $p['percent'] }}%"></div>
                                </div>
                                <span>{{ $p['percent'] }}%</span>
                            </div>
                            <p class="dsb-course__meta">{{ $p['done'] }} dari {{ $p['total'] }} materi selesai</p>
                        @endif
                        <div class="mc-foot">
                            <a href="{{ $action['url'] }}" class="dsb-btn mc-btn--{{ $action['style'] }}" @if ($action['new_tab']) target="_blank" rel="noopener" @endif>
                                <i class="uil {{ $action['icon'] }}" aria-hidden="true"></i> {{ $action['label'] }}
                            </a>
                            @if ($rc['can_retake'])
                                {{-- Taking the course again creates a new enrolment; this certificate stays valid. --}}
                                <form method="POST" action="{{ url('course/retake') }}" class="mc-retake">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ getEncryptId($item->cu_id) }}">
                                    <button type="submit" class="dsb-btn mc-btn--warning"><i class="uil uil-redo" aria-hidden="true"></i> Ambil Ulang</button>
                                </form>
                            @endif
                            @if ($item->status === \App\Support\MyCourseCard::STATUS_DONE)
                                <div class="dropdown">
                                    <button type="button" class="mc-more" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Pilihan lain untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('mycourse/preview-pre?id='.$item->id) }}">Preview Pre Test</a>
                                        <a class="dropdown-item" href="{{ url('mycourse/preview-materi?id='.$item->id) }}">Preview Materi</a>
                                        <a class="dropdown-item" href="{{ url('mycourse/preview-post?id='.$item->id) }}">Preview Post Test</a>
                                    </div>
                                </div>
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
