@extends('layouts.app')

@section('title', 'Detail Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Detail Pembelajaran</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Detail Pembelajaran</h2>
            </div>
            <div class="statement_content">
                <div class="row">
                    <div class="col-4">
                        <span class="font-weight-bold">Judul Pembelajaran</span>
                        <p>{{ $data->course->title }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Nama Peserta</span>
                        <p>{{ $data->user->name }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Status Pembelajaran</span>
                        <p>{{ $data->status }}</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-4">
                        <span class="font-weight-bold">Skor Pre Test</span>
                        <p>{{ number_format($data->score_pre, 2) }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Skor Post Test</span>
                        <p>{{ number_format($data->score_post, 2) }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Sertifikat</span>
                        <p>{{ $data->certificate ? 'Sudah Terbit' : 'Belum Selesai' }}</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-4">
                        <span class="font-weight-bold">Rating</span>
                        <p>{{ $data->rating ?? '-' }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Review</span>
                        <p>{{ $data->feedback ?? '-' }}</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Sembuyikan Nama Review</span>
                        <p>{{ $data->feedback_secret ? 'Iya' : 'Tidak' }}</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-4">
                        <span class="font-weight-bold">Mulai Pembelajaran</span>
                        <p>{{ IndonesianDateTime($data->created_at) }} WIB</p>
                    </div>
                    <div class="col-4">
                        <span class="font-weight-bold">Selesai Pembelajaran</span>
                        <p>{{ ($data->feedback_at) ? IndonesianDateTime($data->feedback_at).' WIB' : '-' }}</p>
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
