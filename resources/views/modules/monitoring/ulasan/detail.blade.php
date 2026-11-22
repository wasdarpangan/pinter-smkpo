@extends('layouts.app')

@section('title', 'Detail Ulasan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Pemantauan</li>
            <li><a href="{{ url('monitoring/ulasan/index') }}">Ulasan</a></li>
            <li aria-current="page">Detail</li>
        </ol>
        <h2 class="thm-page-header__title">Detail Ulasan</h2>
        <p class="thm-page-header__subtitle">{{ $ulasan->user_name }} &middot; {{ $ulasan->title }}</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('monitoring/ulasan/index') }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-detail-grid">
    <section class="thm-card">
        <h3 class="thm-card__title">Ulasan</h3>
        <dl class="thm-kv">
            <dt>Judul Pelatihan</dt>
            <dd>{{ $ulasan->title }}</dd>
            <dt>Nama Peserta</dt>
            <dd>{{ $ulasan->user_name }}</dd>
            <dt>Rating</dt>
            <dd>@if ($ulasan->rating)<i class="uil uil-star text-warning" aria-hidden="true"></i> {{ $ulasan->rating }}@else - @endif</dd>
            <dt>Ulasan</dt>
            <dd>{{ $ulasan->feedback ?? '-' }}</dd>
            <dt>Tanggal Ulasan</dt>
            <dd>{{ $ulasan->created_at ? date('d-m-Y H:i', strtotime($ulasan->created_at)) : '-' }} WIB</dd>
        </dl>
    </section>
    @if(isset($survey_ratings) && count($survey_ratings))
        <section class="thm-card p-0 thm-table-card thm-table-card--admin">
            <div class="thm-table-card__toolbar">
                <h3 class="thm-card__title mb-0">Penilaian Survei</h3>
            </div>
            <div class="table-responsive">
                <table class="table ucp-table mb-0">
                    <thead>
                        <tr>
                            <th>Survei</th>
                            <th class="text-right">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($survey_ratings as $survey)
                            <tr>
                                <td class="thm-cell-wrap">{{ $survey->label }}</td>
                                <td class="text-right">{{ $survey->poin }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection
