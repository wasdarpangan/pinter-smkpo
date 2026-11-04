@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
<div class="_215b15">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="title125">
                    <div class="titleleft">
                        <div class="ttl121">
                            <i class="uil uil-database-alt"></i> Materi Pembelajaran
                        </div>
                    </div>
                </div>
                <div class="title126">
                    <h2>Judul Pembelajaran > {{ $lecture->course->title }}</h2>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="faq1256">
    <div class="container">
        <div class="row">
            @include('layouts.notification')
            <div class="col-lg-3 col-md-5">
                <div class="fcrse_3 frc123">
                    <div class="cater_ttle">
                        <h4>Daftar Materi</h4>
                    </div>
                    <div class="learn-progress" style="padding: 0 20px 15px 20px;">
                        <small class="d-block mb-1" id="learn-progress-label">{{ $progress['done'] }} dari {{ $progress['total'] }} materi selesai</small>
                        <div class="progress" style="height: 8px;" title="Progres pelatihan {{ $progress['percent'] }}%">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $progress['percent'] }}%;" aria-valuenow="{{ $progress['percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <ul class="allcate15">
                        @php $reachable = true; @endphp
                        @foreach ($contents as $key => $content)
                            @php
                                $current = $item && ($item->id == $content->id);
                                $state = $content->is_done ? 'done' : ($reachable ? 'open' : 'locked');
                                if (!$content->is_done) {
                                    $reachable = false;
                                }
                                $cls = $current ? 'text-primary' : ($state === 'done' ? 'text-success' : ($state === 'open' ? '' : 'text-muted'));
                            @endphp
                            @if ($state === 'locked')
                                <li>
                                    <a href="javascript:void(0);" class="ct_item {{ $cls }}" title="Selesaikan materi sebelumnya" aria-disabled="true">
                                        <i class="uil uil-file-lock-alt"></i> {{ $content->title }}
                                        <small class="d-block text-muted">Selesaikan materi sebelumnya</small>
                                    </a>
                                </li>
                            @else
                                <li>
                                    <a href="{{ url('mycourse/learn?id='.$cu->id.((string) $lecture->id !== (string) $cu->id ? '&lecture_id='.$lecture->id : '').'&cuc_id='.$content->id) }}" class="ct_item {{ $cls }}" @if ($current) aria-current="page" @endif>
                                        @if ($state === 'done')
                                            <i class="uil uil-check-circle text-success" title="Selesai"></i>
                                        @else
                                            <i class="uil {{ getIconFileType($content->type) }}"></i>
                                        @endif
                                        {{ $content->title }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                        <li style="padding: 10px 20px 20px 20px;">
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
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-9 col-md-7">
                <div class="top_countries"  style="margin-top:13px !important;">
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
                            <div class="alert alert-info">Materi untuk pembelajaran ini belum tersedia.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')

@endsection

@section('js')

@endsection
