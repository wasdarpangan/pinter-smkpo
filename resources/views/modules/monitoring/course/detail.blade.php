@extends('layouts.app')

@section('title', 'Detail Pembelajaran')

@section('content')
@php($tone = $data->status === 'Selesai' ? 'success' : ($data->status === 'Belum Aktif' ? 'neutral' : 'info'))
{{-- Issued certificate: same rule as mycourse/certificate and Sertifikat Saya. --}}
@php($issued = $data->status === 'Selesai' && filled($data->certificate_number))
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Pemantauan</li>
            <li><a href="{{ url('monitoring/course/index') }}">Pelatihan</a></li>
            <li aria-current="page">Detail</li>
        </ol>
        <h2 class="thm-page-header__title">Detail Pembelajaran</h2>
        <p class="thm-page-header__subtitle">{{ $data->user->name ?? '-' }} &middot; {{ $data->course->title ?? '-' }}</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('monitoring/course/index') }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<section class="thm-card mb-3">
    <h3 class="thm-card__title">Pembelajaran</h3>
    <dl class="thm-kv">
        <dt>Judul Pembelajaran</dt>
        <dd>{{ $data->course->title ?? '-' }}</dd>
        <dt>Nama Peserta</dt>
        <dd>{{ $data->user->name ?? '-' }}</dd>
        <dt>Status Pembelajaran</dt>
        <dd>@if ($data->status)<span class="thm-badge thm-badge--{{ $tone }}">{{ $data->status }}</span>@else - @endif</dd>
        <dt>Mulai Pembelajaran</dt>
        <dd>{{ IndonesianDateTime($data->created_at) }} WIB</dd>
        <dt>Selesai Pembelajaran</dt>
        <dd>{{ ($data->feedback_at) ? IndonesianDateTime($data->feedback_at).' WIB' : '-' }}</dd>
    </dl>
</section>
<div class="thm-detail-grid">
    <section class="thm-card">
        <h3 class="thm-card__title">Hasil dan sertifikat</h3>
        <dl class="thm-kv">
            <dt>Skor Pre Test</dt>
            <dd>{{ number_format($data->score_pre, 2) }}</dd>
            <dt>Skor Post Test</dt>
            <dd>{{ number_format($data->score_post, 2) }}</dd>
            <dt>Percobaan Post Test</dt>
            <dd>
                @if ($attempts['done'] > 0)
                    {{ $attempts['done'] }} dari {{ $attempts['max'] }} ({{ $attempts['done'] - 1 }} kali ulang, maks. {{ $attempts['max'] - 1 }})
                @else
                    Belum dikerjakan (maks. {{ $attempts['max'] }} kali)
                @endif
            </dd>
            <dt>Sertifikat</dt>
            <dd>
                @if ($issued)
                    <span class="thm-badge thm-badge--success">Sudah Terbit</span>
                    @if ($recert['due'])
                        <span class="thm-badge thm-badge--warning">{{ \App\Services\Learning\Recertification::LABEL_DUE }}</span>
                    @endif
                @else
                    <span class="thm-badge thm-badge--neutral">Belum Selesai</span>
                @endif
            </dd>
            <dt>Nomor Sertifikat</dt>
            <dd>{{ $issued ? $data->certificate_number : '-' }}</dd>
            <dt>Tanggal Terbit</dt>
            <dd>{{ ($issued && $data->feedback_at) ? IndonesianDateTime($data->feedback_at).' WIB' : '-' }}</dd>
        </dl>
    </section>
    <section class="thm-card">
        <h3 class="thm-card__title">Ulasan</h3>
        <dl class="thm-kv">
            <dt>Rating</dt>
            <dd>{{ $data->rating ?? '-' }}</dd>
            <dt>Ulasan</dt>
            <dd>{{ $data->feedback ?? '-' }}</dd>
            <dt>Sembunyikan Nama di Ulasan</dt>
            <dd>{{ $data->feedback_secret ? 'Iya' : 'Tidak' }}</dd>
        </dl>
    </section>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection
