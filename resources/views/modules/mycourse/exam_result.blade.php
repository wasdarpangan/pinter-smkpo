@extends('layouts.app')

@section('title', 'Hasil ' . $quiz->category)

@section('content')
    <div class="row">
        <div class="col-lg-12 mb-30">
            <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Hasil {{ $quiz->category }}</h2>
        </div>
        @include('layouts.notification')
        @if (strpos($data['btn_label'], 'Feedback') !== false)
            <div class="col-lg-12">
                <div class="alert alert-warning alert-dismissible d-flex align-items-center fade show pulse">
                    <i class="fa fa-info-circle"></i>
                    <strong class="mx-2">Perhatian!</strong> Harap mengisi feedback untuk mendapatkan sertifikat
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        @endif
        <div class="col-md-12">
            <div class="top_countries">
                <div class="statement_content" style="padding: 80px;">
                    <div class="row justify-content-md-center">
                        <div class="col-md-6">
                            <div class="certi_form rght1528 mb-0 pb-0">
                                <div class="test_result_bg">
                                    <ul class="test_result_left">
                                        <li>
                                            <div class="result_dt">
                                                <i class="uil uil-check right_ans"></i>
                                                <p>Right<span>({{ $data['right_answer'] }})</span></p>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="result_dt">
                                                <i class="uil uil-times wrong_ans"></i>
                                                <p>Wrong<span>({{ $data['wrong_answer'] }})</span></p>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="result_dt">
                                                <h4>{{ number_format($data['total_poin'], 0) }}</h4>
                                                <p>Score of 100</p>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="certi_form rght1528 mt-0 pb-0">
                                <div class="test_result_bg">
                                    <div class="result_content">
                                        <h2>{{ $data['title'] }}</h2>
                                        <p>{{ $data['description'] }}</p>
                                        <a href="{{ $data['btn_url'] }}" class="download_btn">{{ $data['btn_label'] }}</a>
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
    <script type="text/javascript">
        jQuery('.pulse').pulsate({
            color: "#856404",
            speed: 500,
            reach: 20,
            glow: true,
        });
    </script>
@endsection
