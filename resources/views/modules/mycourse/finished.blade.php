@extends('layouts.app')

@section('title', 'Pelatihan Selesai')

@section('content')
<div class="dsb mc">
    <div class="mc-head">
        <div>
            <h2 class="thm-page-header__title"><i class="uil uil-award" aria-hidden="true"></i> Pelatihan Selesai</h2>
            <p class="thm-page-header__subtitle">{{ $cu->course->title }}</p>
        </div>
    </div>

    <div class="row">@include('layouts.notification')</div>

    <section class="dsb-card mc-done">
        <span class="mc-done__icon" aria-hidden="true"><i class="uil uil-trophy"></i></span>
        <h3 class="mc-result__title">Selamat, {{ session('name') }}!</h3>
        <p class="mc-result__desc">Selamat kamu telah menyelesaikan Pelatihan {{ $cu->course->title }} dengan baik</p>
        <div class="mc-done__actions">
            {{-- Same rule as the download itself: only a Selesai enrolment with a certificate number. --}}
            @if ($cu->status === 'Selesai' && filled($cu->certificate_number))
                <a href="{{ url('mycourse/certificate?id='.$cu->id) }}" class="dsb-btn mc-btn--success" target="_blank" rel="noopener"><i class="uil uil-file-download mr-1" aria-hidden="true"></i> Unduh Sertifikat</a>
            @else
                <span class="thm-badge thm-badge--neutral">Sertifikat belum terbit</span>
            @endif
            <a href="{{ url('mycourse/index') }}" class="dsb-btn mc-btn-soft">Ke Pelatihan Saya</a>
        </div>
    </section>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
