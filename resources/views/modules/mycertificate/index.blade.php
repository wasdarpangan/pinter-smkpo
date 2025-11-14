@extends('layouts.app')

@section('title', 'My Certificate')

@section('content')
<div class="row">
    <div class="col-lg-12">	
        <h2 class="st_title"><i class="uil uil-award"></i> Sertifikat Saya</h2>
    </div>					
</div>
<div class="row" style="min-height: 80vh;">
    <div class="col-12">
        <div class="mt-10">
            <div class="card_dash1">
                <div class="card_dash_left1">
                    <i class="uil uil-award"></i>
                    <h1>Daftar Sertifikat {{config('app.name')}}</h1>
                </div>
            </div>
            <div class="table-cerificate">
                <div class="table-responsive">
                    <table class="table ucp-table" id="content-table">
                        <thead class="thead-s">
                            <tr>
                                <th class="text-center" scope="col">No</th>
                                <th scope="col">Judul</th>
                                <th class="text-center" scope="col">Dibuat</th>
                                <th class="text-center" scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $key => $item)
                                <tr>
                                    <td class="text-center">{{ $key+1 }}</td>
                                    <td class="text-left">{{ $item->course->title }}</td>
                                    <td class="text-center">{{ date('d F Y', strtotime($item->feedback_at)) }}</td>
                                    <td class="text-center">
                                        <a href="{{ url('mycourse/certificate?id='.$item->id) }}" class="download_btn" style="margin-top: 0px;" target="_blank"><span class="fa fa-download"></span> Download Sertifikat</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center" colspan="4">- Data tidak tersedia -</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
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
