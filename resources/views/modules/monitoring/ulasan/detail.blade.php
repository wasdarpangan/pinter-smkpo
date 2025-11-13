@extends('layouts.app')

@section('title', 'Detail Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Detail Ulasan</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 50vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Detail Ulasan</h2>
            </div>
            <div class="statement_content">
                <div class="row">
                    <div class="col-6">
                        <span class="font-weight-bold">Judul Pelatihan</span>
                        <p>{{ $ulasan->title }}</p>
                    </div>
                    <div class="col-6">
                        <span class="font-weight-bold">Nama Peserta</span>
                        <p>{{ $ulasan->user_name }}</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-6">
                        <span class="font-weight-bold">Rating</span>
                        <p>{{ $ulasan->rating ?? '-' }}</p>
                    </div>
                    <div class="col-6">
                        <span class="font-weight-bold">Ulasan</span>
                        <p>{{ $ulasan->feedback ?? '-' }}</p>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-6">
                        <span class="font-weight-bold">Tanggal Ulasan</span>
                        <p>{{ $ulasan->created_at ? date('d-m-Y H:i', strtotime($ulasan->created_at)) : '-' }} WIB</p>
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
