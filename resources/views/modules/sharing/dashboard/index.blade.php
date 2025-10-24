@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="row">
        @include('layouts.notification')
    </div>
    <div class="row">
        <div class="col-lg-12">
            <h2 class="st_title mb-0"><i class="uil uil-apps"></i> Dashboard</h2>
        </div>
    </div>
    <div class="row">
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>TOTAL ALL DOKUMEN</h5>
                    <h2>0</h2>
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/sharing/3521592_829.svg') }}" height="70px" width="70px"
                        alt="">
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>TOTAL PUBLIC DOKUMEN</h5>
                    <h2>0</h2>
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/sharing/66197690_9629334.svg') }}" alt="">
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>TOTAL PRIVATE DOKUMEN</h5>
                    <h2>0</h2>
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/sharing/15742698_5667051.svg') }}" alt="">
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>TOTAL KATEGORI</h5>
                    <h2>0</h2>
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/sharing/12977774_5130167.svg') }}" alt="">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xl-12 col-lg-12 col-md-12" style="min-height: 70vh;">            
            <div class="section3125 mt-50" style="display:none">
                <div class="top_countries mt-30">
                    <div class="top_countries_title">
                        <h2>Chart Dokumen</h2>
                    </div>
                    <div class="statement_content">
                        
                    </div>
                </div>
            </div>
            <div class="section3125 mt-10" style="display:none">
                <div class="top_countries mt-30">
                    <div class="top_countries_title">
                        <h2>History Dokumen</h2>
                    </div>
                    <div class="statement_content">
                        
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
