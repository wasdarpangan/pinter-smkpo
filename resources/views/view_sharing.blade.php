@extends('layouts.app')

@section('title', 'File Sharing')

@section('content')
<div class="row">
    {{-- Breadcrumb navigation --}}
    @if (!empty($data))
        <div class="col-12 mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb" style="background:transparent;padding-left:0;">
                    <li class="breadcrumb-item"><a href="{{ url('file-sharing-pinter-smpko') }}">Pusat Informasi PINTeR SMKPO</a></li>
                    @php
                        $breadcrumb = [];
                        $parent = $data;
                        while (!empty($parent) && !empty($parent->parent_id)) {
                            $parent = \App\Models\Sharing::where('id', $parent->parent_id)->first();
                            if ($parent) {
                                array_unshift($breadcrumb, $parent);
                            }
                        }
                    @endphp
                    @foreach ($breadcrumb as $crumb)
                        <li class="breadcrumb-item"><a href="{{ url('file-sharing-pinter-smpko/view/'.$crumb->id) }}">{{ $crumb->title }}</a></li>
                    @endforeach
                    <li class="breadcrumb-item active" aria-current="page">{{ $data->title }}</li>
                </ol>
            </nav>
        </div>
    @endif
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-file"></i> Pusat Informasi PINTeR SMKPO</h2>
    </div>
    <div class="col-md-12">
        <div class="_14d25" style="min-height: 80vh;">
            <div class="row">
                @foreach ($folder as $item)
                    <div class="col-lg-3 col-md-4">
                        <div class="fcrse_1 mt-30 text-center" style="min-height:320px;display:flex;flex-direction:column;justify-content:center;align-items:center;">
                            <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="fcrse_img">
                                <i class="uil uil-folder" style="font-size:48px;color:#f7b731;"></i>
                            </a>
                            <div class="fcrse_content">
                                <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="crse14s d-block text-center" style="font-weight:500;">{{ $item->title }}</a>
                                <div class="vdtodt">
                                    <!-- <span class="vdt14">Folder</span> -->
                                </div>
                                <!-- <a href="{{ url('file-sharing-pinter-smpko/view/'.$item->id) }}" class="btn btn-success btn-sm mt-2">Buka</a> -->
                            </div>
                        </div>
                    </div>
                @endforeach
                @foreach ($file as $item)
                    <div class="col-lg-3 col-md-4">
                        <div class="fcrse_1 mt-30 text-center" style="min-height:320px;display:flex;flex-direction:column;justify-content:center;align-items:center;">
                            @php
                                $ext = strtolower(pathinfo($item->file, PATHINFO_EXTENSION));
                                $isImage = in_array($ext, ['jpg','jpeg','png','gif','bmp','webp']);
                                $isVideo = in_array($ext, ['mp4','webm','ogg','mov','avi']);
                                $isDoc = in_array($ext, ['pdf','doc','docx','xls','xlsx','ppt','pptx']);
                            @endphp
                            <a href="{{ route('file.preview', $item->id) }}" target="_blank" class="fcrse_img">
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
                                <a href="{{ route('file.preview', $item->id) }}" target="_blank" class="crse14s d-block text-center" style="font-weight:500;">{{ $item->title }}</a>
                                <div class="vdtodt">
                                    <!-- <span class="vdt14">File</span> -->
                                </div>
                                <div class="d-flex flex-column align-items-center mt-2">
                                    <a href="{{ route('file.preview', $item->id) }}" target="_blank" class="btn btn-success btn-sm flex-fill mb-2" style="min-width: 90px; max-width: 140px;">Pratinjau</a>
                                    <a href="{{ url('file-sharing-pinter-smpko/download/'.$item->id) }}" class="btn btn-primary btn-sm flex-fill" style="min-width: 90px; max-width: 140px;">Unduh</a>
                                </div>
                            </div>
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
@endsection
