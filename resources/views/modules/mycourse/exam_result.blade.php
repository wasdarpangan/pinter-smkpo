@extends('layouts.app')

@section('title', 'Hasil ' . $quiz->category)

@section('content')
<div class="dsb mc">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-chart-bar" aria-hidden="true"></i> Hasil {{ $quiz->category }}</h2>
            <p class="thm-page-header__subtitle">{{ $cu->course->title }}</p>
        </div>
    </div>

    <div class="row">@include('layouts.notification')</div>

    @include('partials.password_change_required_banner')

    @if (strpos($data['btn_label'], 'Feedback') !== false)
        <div class="alert alert-warning d-flex align-items-center" role="status">
            <i class="uil uil-info-circle mr-2" aria-hidden="true"></i>
            <span><strong>Perhatian!</strong> Harap mengisi feedback untuk mendapatkan sertifikat</span>
        </div>
    @endif

    <section class="dsb-card mc-result">
        <div class="mc-result__score">
            <span class="mc-result__value">{{ number_format($data['total_poin'], 0) }}</span>
            <span class="mc-result__of">Nilai (dari 100)</span>
        </div>
        <div class="mc-result__body">
            <h3 class="mc-result__title">{{ $data['title'] }}</h3>
            <p class="mc-result__desc">{{ $data['description'] }}</p>
            @if (!empty($data['retry_max']))
                <ul class="mc-retry" aria-label="Kesempatan Post Test ulang: {{ $data['retry_left'] }} dari {{ $data['retry_max'] }} tersisa">
                    @for ($i = 1; $i <= $data['retry_max']; $i++)
                        <li class="mc-retry__dot {{ $i <= $data['retry_max'] - $data['retry_left'] ? 'is-used' : 'is-left' }}" aria-hidden="true"></li>
                    @endfor
                    <li class="mc-retry__legend" aria-hidden="true">Kesempatan ulang: {{ $data['retry_left'] }} dari {{ $data['retry_max'] }} tersisa</li>
                </ul>
            @endif
            <ul class="mc-result__stats">
                <li class="is-right"><i class="uil uil-check-circle" aria-hidden="true"></i> <strong>{{ $data['right_answer'] }}</strong> jawaban benar</li>
                <li class="is-wrong"><i class="uil uil-times-circle" aria-hidden="true"></i> <strong>{{ $data['wrong_answer'] }}</strong> jawaban salah</li>
            </ul>
            <a href="{{ $data['btn_url'] }}" class="dsb-btn mc-btn--primary download_btn">{{ $data['btn_label'] }} <i class="uil uil-arrow-right ml-1" aria-hidden="true"></i></a>
        </div>
    </section>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
