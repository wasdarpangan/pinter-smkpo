<!-- @extends('layouts.sharing') -->
@extends('layouts.app')

@section('title', 'Pusat Informasi PINTeR SMKPO')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-file"></i> Pusat Informasi PINTeR SMKPO</h2>
    </div>
    @include('layouts.notification')
    <div class="col-xl-12 col-lg-8">
        <div class="section3125">
            <div class="explore_search">
                <div class="ui search focus">
                    <div class="ui left icon input swdh11">
                        <input class="prompt srch_explore" type="text" placeholder="Cari nama file/kategori" onchange="querySearch(this.value)">
                        <i class="uil uil-search-alt icon icon2"></i>
                    </div>
                </div>
            </div>                          
        </div>                          
    </div>
    <div class="col-md-12">
        <div class="_14d25" style="min-height: 80vh;">
            <div class="row">
                @foreach ($data as $item)
                    <div class="col-lg-3 col-md-4">
                        <div class="fcrse_1 mt-30">
                            <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="fcrse_img">
                                <img src="{{ asset('asse/images/file.png') }}" alt="File">
                                <div class="course-overlay">
                                    <span class="play_btn1"><i class="uil uil-file"></i></span>
                                </div>
                            </a>
                            <div class="fcrse_content">
                                <div class="eps_dots more_dropdown">
                                    <a href="javascript:void(0)"><i class="uil uil-ellipsis-v"></i></a>
                                    <div class="dropdown-content">
                                        <a href="{{ url('file-sharing-pinter-smpko/download/'.$item->id) }}">Unduh</a>
                                    </div>
                                </div>
                                <div class="vdtodt">
                                    <span class="vdt14">{{ $item->category ?? '-' }}</span>
                                    <span class="vdt14">{{ intervalTime($item->created_at) }}</span>
                                </div>
                                <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="crse14s">{{ $item->title }}</a>
                                <div class="auth1lnkprce">
                                    <p class="cr1fot">oleh SMKPO</p>
                                </div>
                            </div>
                        </div>                                                 ￼
                    </div>
                @endforeach
            </div>              
        </div>              
    </div>              
</div>
@endsection


@section('css')
    <link href="{{ asset('asse/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('asse/css/responsive.css') }}" rel="stylesheet">
    <link href="{{ asset('asse/css/night-mode.css') }}" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="{{ asset('asse/vendor/semantic/semantic.min.css') }}"> 
@endsection

@section('js')
    <script src="{{ asset('asse/vendor/semantic/semantic.min.js') }}"></script>
    <script src="{{ asset('asse/js/custom.js') }}"></script>
    <script src="{{ asset('asse/js/night-mode.js') }}"></script>
    <script type="text/javascript">
        function querySearch(term) {
            location.href = '{{ url('file-sharing-pinter-smpko') }}?q='+term;
        }
    </script>
@endsection
