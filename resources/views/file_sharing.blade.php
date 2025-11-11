<!-- @extends('layouts.sharing') -->
@extends('layouts.app')

@section('title', 'Pusat Informasi PINTeR SMKPO')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-file"></i> Pusat Informasi PINTeR SMKPO</h2>
    </div>
    @include('layouts.notification')
    <!-- <div class="col-xl-12 col-lg-8">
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
    </div> -->
    <div class="col-md-12">
        <div class="_14d25" style="min-height: 80vh;">
            <div class="row">
                @foreach ($data as $item)
                    <div class="col-lg-3 col-md-4">
                        <div class="fcrse_1 mt-30 text-center">
                            @if (empty($item->file))
                                <!-- Folder visual -->
                                <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="fcrse_img">
                                    <i class="uil uil-folder" style="font-size:48px;color:#f7b731;"></i>
                                </a>
                                <div class="fcrse_content">
                                    <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="crse14s d-block text-center" style="font-weight:500;">{{ $item->title }}</a>
                                    <div class="vdtodt">
                                        <!-- <span class="vdt14">Folder</span> -->
                                        {{-- <span class="vdt14">{{ intervalTime($item->created_at) }}</span> --}}
                                    </div>
                                </div>
                            @else
                                <!-- File visual -->
                                <a href="{{ url('file-sharing-pinter-smpko/download/'.$item->id) }}" class="fcrse_img">
                                    @php
                                        $ext = strtolower(pathinfo($item->file, PATHINFO_EXTENSION));
                                        $isImage = in_array($ext, ['jpg','jpeg','png','gif','bmp','webp']);
                                        $isVideo = in_array($ext, ['mp4','webm','ogg','mov','avi']);
                                        $isDoc = in_array($ext, ['pdf','doc','docx','xls','xlsx','ppt','pptx']);
                                    @endphp
                                    @if ($isImage)
                                        <img src="{{ url('storage/'.$item->file) }}" alt="{{ $item->title }}" style="max-width:100%;max-height:120px;border-radius:8px;object-fit:cover;">
                                    @elseif ($isVideo)
                                        <video src="{{ url('storage/'.$item->file) }}" style="max-width:100%;max-height:120px;border-radius:8px;object-fit:cover;" controls preload="metadata"></video>
                                    @elseif ($isDoc)
                                        <i class="uil uil-file-alt" style="font-size:48px;color:#fd9644;"></i>
                                    @else
                                        <i class="uil uil-file" style="font-size:48px;color:#4b7bec;"></i>
                                    @endif
                                </a>
                                <div class="fcrse_content">
                                    <a href="{{ url('file-sharing-pinter-smpko/download/'.$item->id) }}" class="crse14s d-block text-center" style="font-weight:500;">{{ $item->title }}</a>
                                    <div class="vdtodt">
                                        <span class="vdt14">File</span>
                                        {{-- <span class="vdt14">{{ intervalTime($item->created_at) }}</span> --}}
                                    </div>
                                </div>
                            @endif
                        </div>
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
