@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
<div class="container mc-learn">
    <ol class="thm-breadcrumb">
        <li><a href="{{ url('mycourse/index') }}">Pelatihan Saya</a></li>
        <li aria-current="page">{{ $lecture->course->title }}</li>
    </ol>
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-play-circle" aria-hidden="true"></i> {{ $lecture->course->title }}</h2>
            <p class="thm-page-header__subtitle">Materi Pembelajaran &middot; selesaikan materi secara berurutan.</p>
        </div>
    </div>
    <div class="row">@include('layouts.notification')</div>
    <div class="mc-learn__grid">
        <aside class="dsb-card mc-learn__side">
            <h3 class="dsb-section__title">Daftar Materi</h3>
            <div class="mc-prog mt-2" title="Progres pelatihan {{ $progress['percent'] }}%">
                <div class="dsb-progress" role="progressbar" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres pelatihan">
                    <div class="dsb-progress__bar" style="width: {{ $progress['percent'] }}%;"></div>
                </div>
                <span>{{ $progress['percent'] }}%</span>
            </div>
            <small class="dsb-course__meta d-block mb-2" id="learn-progress-label">{{ $progress['done'] }} dari {{ $progress['total'] }} materi selesai</small>
            <ul class="mc-lessons">
                @php $reachable = true; @endphp
                @foreach ($contents as $key => $content)
                    @php
                        $current = $item && ($item->id == $content->id);
                        $state = $content->is_done ? 'done' : ($reachable ? 'open' : 'locked');
                        if (!$content->is_done) {
                            $reachable = false;
                        }
                    @endphp
                    @if ($state === 'locked')
                        <li>
                            <span class="mc-lesson is-locked" title="Selesaikan materi sebelumnya" aria-disabled="true">
                                <i class="uil uil-lock-alt" aria-hidden="true"></i>
                                <span class="mc-lesson__body">{{ $content->title }}<small>Selesaikan materi sebelumnya</small></span>
                            </span>
                        </li>
                    @else
                        <li>
                            <a href="{{ url('mycourse/learn?id='.$cu->id.((string) $lecture->id !== (string) $cu->id ? '&lecture_id='.$lecture->id : '').'&cuc_id='.$content->id) }}" class="mc-lesson {{ $current ? 'is-current' : '' }} {{ $state === 'done' ? 'is-done' : '' }}" @if ($current) aria-current="page" @endif>
                                @if ($state === 'done')
                                    <i class="uil uil-check-circle" aria-hidden="true"></i>
                                @else
                                    <i class="uil {{ getIconFileType($content->type) }}" aria-hidden="true"></i>
                                @endif
                                <span class="mc-lesson__body">{{ $content->title }}@if ($state === 'done')<small>Selesai</small>@endif</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
            <div class="mc-learn__actions">
                            @if ($prev)
                                <a href="{{ $prev['url'] }}" class="btn btn-outline-secondary btn-block mb-2"><i class="uil uil-angle-left"></i> {{ $prev['label'] }}</a>
                            @endif

                            @if ($item && !$completion['done'] && !in_array($item->type, ['video', 'iframe'], true))
                                {{-- Dokumen: peserta mengonfirmasi sendiri. --}}
                                <form method="POST" action="{{ url('mycourse/content_done') }}" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="cuc_id" value="{{ $item->id }}">
                                    <button type="submit" class="btn btn-success btn-block"><i class="uil uil-check"></i> Tandai selesai &amp; lanjut</button>
                                </form>
                            @endif

                            @if ($btn['url'])
                                @if ($btn['method'] === 'post')
                                    <form method="POST" action="{{ $btn['url'] }}" class="js-next-step-form">
                                        @csrf
                                        @foreach ($btn['fields'] as $name => $value)
                                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                        @endforeach
                                        <button type="submit" class="btn btn-{{ $btn['color'] }} btn-block js-next-step" @if (!$btn['enabled']) disabled aria-disabled="true" @endif>{{ $btn['label'] }}</button>
                                    </form>
                                @else
                                    <a href="{{ $btn['enabled'] ? $btn['url'] : 'javascript:void(0);' }}" data-href="{{ $btn['url'] }}" class="btn btn-{{ $btn['color'] }} btn-block js-next-step {{ $btn['enabled'] ? '' : 'disabled' }}" @if (!$btn['enabled']) aria-disabled="true" @endif>{{ $btn['label'] }}</a>
                                @endif
                                @if (!$btn['enabled'])
                                    <small class="d-block text-muted mt-1 js-next-step-hint">{{ $btn['final'] ? 'Aktif setelah semua materi selesai.' : 'Aktif setelah materi ini selesai.' }}</small>
                                @endif
                            @endif
            </div>
        </aside>
        <div class="dsb-card mc-learn__content">
            <div class="statement_content">
                        @if ($item)
                            <div id="learn-completion"
                                 data-url="{{ url('mycourse/content_done') }}"
                                 data-cuc-id="{{ $item->id }}"
                                 data-type="{{ $item->type }}"
                                 data-done="{{ $completion['done'] ? '1' : '0' }}"
                                 data-remaining="{{ $completion['remaining'] }}"
                                 data-video-ratio="{{ $completion['video_ratio'] }}">
                                <div class="alert alert-success py-2 {{ $completion['done'] ? '' : 'd-none' }}" id="learn-done-note">
                                    <i class="uil uil-check-circle"></i> Materi ini sudah selesai.
                                </div>
                                @if (!$completion['done'])
                                    @if ($item->type == 'video')
                                        <div class="alert alert-info py-2" id="learn-todo-note">
                                            Tonton video hingga minimal {{ (int) round($completion['video_ratio'] * 100) }}% untuk melanjutkan ke materi berikutnya.
                                            @if ($completion['remaining'] > 0)
                                                Video boleh dimajukan, tetapi materi baru dapat diselesaikan setelah halaman ini terbuka <b id="learn-countdown">{{ \App\Services\Learning\LearningGate::formatSeconds($completion['remaining']) }}</b> lagi.
                                            @endif
                                        </div>
                                        <div class="alert alert-warning py-2 d-none" id="learn-video-error">
                                            Video tidak dapat diputar di browser ini.
                                            <form method="POST" action="{{ url('mycourse/content_done') }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="cuc_id" value="{{ $item->id }}">
                                                <button type="submit" class="btn btn-sm btn-warning ml-2">Tandai selesai &amp; lanjut</button>
                                            </form>
                                        </div>
                                    @elseif ($item->type == 'iframe')
                                        <div class="alert alert-info py-2" id="learn-todo-note">Materi Selanjutnya aktif dalam <b id="learn-countdown">{{ \App\Services\Learning\LearningGate::formatSeconds($completion['remaining']) }}</b>.</div>
                                    @else
                                        <div class="alert alert-info py-2" id="learn-todo-note">Setelah selesai membaca, tekan <b>Tandai selesai &amp; lanjut</b>.</div>
                                    @endif
                                @endif
                            </div>
                            @if ($item->type == 'pdf')
                                @include('modules.mycourse.view.pdf', ['item' => $item])
                            @elseif ($item->type == 'video')
                                @include('modules.mycourse.view.video', ['item' => $item])
                            @elseif ($item->type == 'iframe')
                                @include('modules.mycourse.view.iframe', ['item' => $item])
                            @else
                                @include('modules.mycourse.view.microsoft', ['item' => $item])
                            @endif
                            <script src="{{ asset('js/learning-progress.js') }}" defer></script>
                        @else
                            <div class="thm-empty">
                                <i class="uil uil-folder-open thm-empty__icon" aria-hidden="true"></i>
                                <p class="thm-empty__title">Materi belum tersedia</p>
                                <p class="thm-empty__text">Materi untuk pembelajaran ini belum tersedia.</p>
                            </div>
                        @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection

@section('js')

@endsection
