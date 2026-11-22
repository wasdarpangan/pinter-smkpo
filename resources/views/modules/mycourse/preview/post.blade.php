@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
@php($timer = (int) ($cu->time_post ?? 0))
<div class="container mc-learn">
    <ol class="thm-breadcrumb">
        <li><a href="{{ url('mycourse/index') }}">Pelatihan Saya</a></li>
        <li>{{ $cu->course->title }}</li>
        <li aria-current="page">Preview Post Test</li>
    </ol>
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-eye" aria-hidden="true"></i> Preview Post Test</h2>
            <p class="thm-page-header__subtitle">{{ $cu->course->title }} &middot; jawaban yang Anda pilih ditandai.</p>
        </div>
    </div>
    <div class="row">@include('layouts.notification')</div>
    <div class="mc-learn__grid">
        <aside class="dsb-card mc-learn__side">
            <dl class="mc-preview-stats">
                <div><dt>Soal</dt><dd>{{ count($questions) }}</dd></div>
                <div><dt>Sisa waktu</dt><dd id="timer">{{ sprintf('%02d:%02d', intdiv($timer, 60), $timer % 60) }}</dd></div>
            </dl>
        </aside>
        <div class="dsb-card mc-learn__content">
            @forelse ($questions as $item)
                <section class="mc-review-q">
                    <p class="mc-exam__counter">Soal {{ $item->order }}</p>
                    <p class="mc-review-q__label">{{ $item->question_label }}</p>
                    <ul class="mc-exam__options">
                        @foreach (json_decode($item->answers, true) as $answer)
                            @php($chosen = $answer['order'] == $item->user_answer)
                            <li class="mc-exam__option is-static {{ $chosen ? 'is-chosen' : '' }}">
                                <span class="mc-exam__letter">{{ getAlphabetFromNumber($answer['order']) }}</span>
                                <span class="mc-exam__text">{{ $answer['label'] }}</span>
                                @if ($chosen)
                                    <span class="thm-badge thm-badge--info ml-auto">Jawaban Anda</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <div class="thm-empty">
                    <i class="uil uil-file-question-alt thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Belum ada soal</p>
                    <p class="thm-empty__text">Tidak ada soal Post Test yang tersimpan untuk pelatihan ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script type="text/javascript">
       $(document).ready(function() {
            $('body').bind('cut copy', function(e) {
              e.preventDefault();
            });
            $("body").on("contextmenu", function(e) {
                return false;
            });
        });
    </script>
@endsection
