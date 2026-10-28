@extends('layouts.app')

@section('title', 'My Course')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-book-alt"></i> Pelatihan Saya</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12">
        <div class="section3125">
            <div class="explore_search">
                <div class="ui search focus">
                    <div class="ui left icon input swdh11">
                        <input class="prompt srch_explore" type="text" value="{{ $q }}" placeholder="Cari judul/deskripsi/kategori pembelajaran Anda" onchange="querySearch(this.value)">
                        <i class="uil uil-search-alt icon icon2"></i>
                    </div>
                </div>
            </div>                          
        </div>                          
    </div>
    <div class="col-md-12 mt-4" style="min-height: 80vh;">
        <div class="_14d25">
            <div class="row">
                @foreach ($items as $key => $item)
                    <div class="col-lg-6 col-md-6 mb-4">
                        <div class="fcrse_1">
                            <a href="{{ url('mycourse/start?id='.$item->id) }}" class="hf_img">
                                <img src="{{ url('storage/'.$item->image) }}" alt="">
                                <div class="course-overlay">
                                    @if (getDiffInDays($item->created_at) <= 3)
                                        <div class="badge_seller">New</div>
                                    @endif
                                    {!! rateCourse($item->cu_id) !!}
                                    <span class="play_btn1"><i class="uil uil-play"></i></span>
                                </div>
                            </a>
                            <div class="hs_content">
                                <div class="eps_dots more_dropdown">
                                    <a href="javascript:void(0)"><i class="uil uil-ellipsis-v"></i></a>
                                    <div class="dropdown-content">
                                         {!! actionWithCourse($item->cu_id) !!}
                                     </div>																											
                                </div>
                                <div class="vdtodt">
                                    <span class="vdt14">{{ intervalTime($item->created_at) }}</span>
                                </div>
                                <a href="{{ url('mycourse/start?id='.$item->id) }}" class="crse14s title900">{{ $item->title }}</a>
                                <a href="{{ url('mycourse/start?id='.$item->id) }}" class="crse-cate">{!! nl2br(e($item->description)) !!}</a>
                                <div class="auth1lnkprce">
                                    <p class="cr1fot">
                                        @if ($item->status == 'Selesai')
                                            <a class='btn btn-sm btn-success text-white' href="{{url('mycourse/preview-pre?id='.$item->id)}}">Preview Pre</a>&nbsp;<a class='btn btn-sm btn-danger text-white' href="{{url('mycourse/preview-materi?id='.$item->id)}}">Preview Materi</a>&nbsp;<a class='btn btn-sm btn-success text-white' href="{{url('mycourse/preview-post?id='.$item->id)}}">Preview Post</a>
                                        @else
                                            {{ $item->status }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>                                               
                    </div>
                @endforeach
            </div>
            {{ $items->links('modules.management.user.pagination') }}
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
            location.href = '{{ url('mycourse/index?q=') }}'+encodeURIComponent(term);
        }
    </script>
@endsection