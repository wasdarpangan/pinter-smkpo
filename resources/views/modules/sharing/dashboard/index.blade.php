@extends('layouts.app')

@section('title', 'Dashboard Informasi SMKPO')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Informasi SMKPO</li>
            <li aria-current="page">Dashboard</li>
        </ol>
        <h2 class="thm-page-header__title">Dashboard Informasi SMKPO</h2>
        <p class="thm-page-header__subtitle">Ringkasan dokumen yang dibagikan di Pusat Informasi.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('sharing/document/index') }}" class="btn btn-primary"><i class="uil uil-folder" aria-hidden="true"></i> Kelola Dokumen</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="dsb-stats">
    <div class="dsb-stat">
        <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-files-landscapes"></i></span>
        <span class="dsb-stat__label">Total dokumen</span>
        <span class="dsb-stat__value">{{ number_format($stats['documents'], 0, ',', '.') }}</span>
    </div>
    <div class="dsb-stat">
        <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-globe"></i></span>
        <span class="dsb-stat__label">Dokumen Public</span>
        <span class="dsb-stat__value">{{ number_format($stats['public'], 0, ',', '.') }}</span>
    </div>
    <div class="dsb-stat">
        <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-lock"></i></span>
        <span class="dsb-stat__label">Dokumen Private</span>
        <span class="dsb-stat__value">{{ number_format($stats['private'], 0, ',', '.') }}</span>
    </div>
    <div class="dsb-stat">
        <span class="dsb-stat__icon" aria-hidden="true"><i class="uil uil-folder"></i></span>
        <span class="dsb-stat__label">Total kategori</span>
        <span class="dsb-stat__value">{{ number_format($stats['folders'], 0, ',', '.') }}</span>
    </div>
</div>
@endsection

@section('css')

@endsection

@section('js')

@endsection
