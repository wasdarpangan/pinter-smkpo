@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-book-alt"></i> Pelatihan</h2>
    </div>
    @include('layouts.notification')
    <div class="col-xl-12 col-lg-8">
        <div class="section3125">
            <div class="explore_search">
                <div class="ui search focus">
                    <div class="ui left icon input swdh11">
                        <input class="prompt srch_explore" type="text" value="{{ $q }}" placeholder="Cari judul/deskripsi/kategori pembelajaran" onchange="querySearch(this.value)">
                        <i class="uil uil-search-alt icon icon2"></i>
                    </div>
                </div>
            </div>                          
        </div>                          
    </div>
    <div class="col-md-12">
        <div class="_14d25" style="min-height: 80vh;">
            <div class="row">
                @foreach ($items as $key => $item)
                    <div class="col-lg-3 col-md-4">
                        <div class="fcrse_1 mt-30">
                            <a href="{{ url('course/view?id='.$item->id) }}" class="fcrse_img">
                                <img src="{{ url('storage/'.$item->image) }}" alt="">
                                <div class="course-overlay">
                                    @if (getDiffInDays($item->created_at) <= 3)
                                        <div class="badge_seller">New</div>
                                    @endif                                    
                                    {!! rateCourse($item->id) !!}
                                    <span class="play_btn1"><i class="uil uil-play"></i></span>
                                </div>
                            </a>
                            <div class="fcrse_content">
                                <div class="eps_dots more_dropdown">
                                    <a href="javascript:void(0)"><i class="uil uil-ellipsis-v"></i></a>
                                    <div class="dropdown-content">
                                         {!! actionWithCourse($item->id) !!}
                                     </div>																											
                                </div>
                                <div class="vdtodt">
                                    <span class="vdt14">{{ countCourseUser($item->id) }} peserta</span>
                                    <span class="vdt14">{{ intervalTime($item->created_at) }}</span>
                                </div>
                                <a href="{{ url('course/view?id='.$item->id) }}" class="crse14s">{{ $item->title }}</a>
                                <a href="{{ url('course/view?id='.$item->id) }}" class="crse-cate">{{ $item->category }}</a>
                                <div class="auth1lnkprce">
                                    <p class="cr1fot">oleh SMKPO</p>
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
            location.href = '{{ url('course/list?q=') }}'+encodeURIComponent(term);
        }
    </script>
@endsection