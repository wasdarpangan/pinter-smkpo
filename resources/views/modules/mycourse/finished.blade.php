@extends('layouts.app')

@section('title', 'Pelatihan Selesai')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Pelatihan Selesai</h2>
    </div>
    @include('layouts.notification')
    <div class="col-md-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="statement_content" style="padding: 10px;">
                <div class="row justify-content-md-center">                 
                    <div class="col-md-6">
                        <div class="certi_form rght1528">
                            <div class="test_result_bg">
                                <div class="result_content">
                                    <h2>Congratulations! {{ session('name') }}</h2>
                                    <p>Selamat kamu telah menyelesaikan Pelatihan {{ $cu->course->title }} dengan baik</p>
                                    <a href="{{ url('mycourse/certificate?id='.$cu->id) }}" class="download_btn" target="_blank"><span class="uil uil-file-download"></span> Download Sertifikat</a>
                                </div>
                            </div>
                        </div>
                    </div>          
                </div>
            </div>
        </div>
    </div>          
</div>
@endsection

@section('css')
    <link href="{{ asset('asse/css/style.css') }}" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ asset('asse/vendor/semantic/semantic.min.css') }}"> 
    <link href="{{ asset('asse/vendor/iCheck/custom.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/iCheck/icheck.min.js') }}"></script>
@endsection