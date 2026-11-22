@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
<div class="container mc-learn">
    <ol class="thm-breadcrumb">
        <li><a href="{{ url('mycourse/index') }}">Pelatihan Saya</a></li>
        <li aria-current="page">Preview Materi</li>
    </ol>
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-eye" aria-hidden="true"></i> {{ $lecture->course->title }}</h2>
            <p class="thm-page-header__subtitle">Preview Materi Pembelajaran</p>
        </div>
    </div>
    <div class="row">@include('layouts.notification')</div>
    <div class="mc-learn__grid">
        <aside class="dsb-card mc-learn__side">
            <h3 class="dsb-section__title mb-2">Daftar Materi</h3>
            <ul class="mc-lessons">
                @foreach ($contents as $content)
                    @php($current = $item && ($item->id == $content->id))
                    <li>
                        @if ($content->is_view)
                            <a href="{{ url('mycourse/preview-materi?id='.$cu->id.'&lecture_id='.$lecture->id.'&cuc_id='.$content->id) }}" class="mc-lesson {{ $current ? 'is-current' : 'is-done' }}" @if ($current) aria-current="page" @endif>
                                <i class="uil {{ getIconFileType($content->type) }}" aria-hidden="true"></i>
                                <span class="mc-lesson__body">{{ $content->title }}</span>
                            </a>
                        @else
                            <span class="mc-lesson is-locked" aria-disabled="true">
                                <i class="uil uil-lock-alt" aria-hidden="true"></i>
                                <span class="mc-lesson__body">{{ $content->title }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($btn['prev']['url'] || $btn['next']['url'])
                <div class="mc-learn__actions">
                    @if ($btn['prev']['url'])
                        <a href="{{ $btn['prev']['url'] }}" class="btn btn-{{ $btn['prev']['color'] }} btn-block">{{ $btn['prev']['label'] }}</a>
                    @endif
                    @if ($btn['next']['url'])
                        <a href="{{ $btn['next']['url'] }}" class="btn btn-{{ $btn['next']['color'] }} btn-block">{{ $btn['next']['label'] }}</a>
                    @endif
                </div>
            @endif
        </aside>
        <div class="dsb-card mc-learn__content">
            <div class="statement_content">
                @if ($item)
                    @if ($item->type == 'pdf')
                        @include('modules.mycourse.view.pdf', ['item' => $item])
                    @elseif ($item->type == 'video')
                        @include('modules.mycourse.view.video', ['item' => $item])
                    @elseif ($item->type == 'iframe')
                        @include('modules.mycourse.view.iframe', ['item' => $item])
                    @else
                        @include('modules.mycourse.view.microsoft', ['item' => $item])
                    @endif
                @else
                    <div class="thm-empty">
                        <i class="uil uil-play-circle thm-empty__icon" aria-hidden="true"></i>
                        <p class="thm-empty__title">Pilih materi</p>
                        <p class="thm-empty__text">Pilih materi yang sudah Anda buka dari daftar untuk melihatnya kembali.</p>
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
