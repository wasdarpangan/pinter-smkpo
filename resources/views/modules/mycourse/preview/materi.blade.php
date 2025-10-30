@extends('layouts.course')

@section('title', 'Materi Pembelajaran')

@section('content')
<div class="_215b15">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">	
                <div class="title125">						
                    <div class="titleleft">					
                        <div class="ttl121">
                            <i class="uil uil-database-alt"></i> Materi Pembelajaran
                        </div>
                    </div>
                </div>											
                <div class="title126">	
                    <h2>Judul Pembelajaran > {{ $lecture->course->title }}</h2>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="faq1256">
    <div class="container">
        <div class="row">
            @include('layouts.notification')
            <div class="col-lg-3 col-md-5">
                <div class="fcrse_3 frc123">
                    <div class="cater_ttle">
                        <h4>Daftar Materi</h4>
                    </div>
                    <ul class="allcate15">
                        @foreach ($contents as $key => $content)
                            @php
                                $cls = 'text-muted';
                                if ($item && ($item->id == $content->id)) {
                                    $cls = 'text-primary';
                                } elseif ($content->is_view) {
                                    $cls = 'text-success';
                                }
                            @endphp
                            <li><a href="{{ $content->is_view ? url('mycourse/preview-materi?id='.$cu->id.'&lecture_id='.$lecture->id.'&cuc_id='.$content->id) : 'javascript:void(0);' }}" class="ct_item {{ $cls }}"><i class="uil {{ $content->is_view ? getIconFileType($content->type) : 'uil-file-lock-alt' }}"></i> {{ $content->title }}</a></li>
                        @endforeach
                        @if ($btn['prev']['url'])
                            <li>
                                <a href="{{ $btn['prev']['url'] }}" class="btn btn-{{ $btn['prev']['color'] }}" style="margin: 0px 0px 20px 20px">{{ $btn['prev']['label'] }}</a>
                            </li>
                        @endif
                        @if ($btn['next']['url'])
                            <li>
                                <a href="{{ $btn['next']['url'] }}" class="btn btn-{{ $btn['next']['color'] }}" style="margin: 0px 0px 20px 20px">{{ $btn['next']['label'] }}</a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="col-lg-9 col-md-7" style="min-height: 80vh;">
                <div class="top_countries"  style="margin-top:13px !important;">
                    <div class="statement_content">
                        @if ($item)
                            @if ($item->type == 'pdf')
                                @include('modules.mycourse.view.pdf', ['item' => $item])
                            @elseif ($item->type == 'video')
                                @include('modules.mycourse.view.video', ['item' => $item])
                            @elseif ($item->type == 'iframe')
                                @include('modules.mycourse.view.iframe', ['item' => $item])
                            @else
                                @include('modules.mycourse.view.microsoft', ['item' => $item])
                            @endif
                        @else
                            <img alt="image" class="img-fluid" src="https://images.pexels.com/photos/247819/pexels-photo-247819.jpeg?auto=compress&cs=tinysrgb&w=1000">
                        @endif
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
