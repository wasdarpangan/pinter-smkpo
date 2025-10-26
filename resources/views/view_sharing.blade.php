@extends('layouts.sharing')

@section('title', 'File Sharing')

@section('content')
   <div class="container mt-5">
        <h2 class="text-center mb-4">📂 Pusat Informasi PiNTER SMKPO</h2>
        <div class="row">
            @foreach ($folder as $item)
            <div class="col-md-4 mt-1">
                <div class="card file-card p-3 text-center shadow-sm">
                    <i class="fas fa-file-pdf fa-3x text-danger"></i>
                    <h5 class="mt-2">{{$item->title}}</h5>
                    <a href="{{url('file-sharing-pinter-smpko/view/'.$item->id)}}" class="btn btn-success btn-sm mt-2">Buka</a>
                </div>
            </div>
            @endforeach
            @foreach ($file as $item)
            <div class="col-md-4 mt-1">
                <div class="card file-card p-3 text-center shadow-sm">
                    <i class="fas fa-file-pdf fa-3x text-danger"></i>
                    <h5 class="mt-2">{{$item->title}}</h5>
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <a href="{{ route('file.preview', $item->id) }}" target="_blank" class="btn btn-success btn-sm flex-fill" style="min-width: 90px; max-width: 140px;">Pratinjau</a>
                            <a target="_blank" href="{{url('file-sharing-pinter-smpko/download/'.$item->id)}}" class="btn btn-primary btn-sm flex-fill" style="min-width: 90px; max-width: 140px;">Unduh</a>
                        </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
@endsection

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
@endsection

@section('js')
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
@endsection
