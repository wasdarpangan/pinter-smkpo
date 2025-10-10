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
    <div class="col-xl-4 col-lg-6 col-md-6">
        <div class="card_dash">
            <div class="card_dash_left">
                <h5>Total Pembelajaran Tersedia</h5>
                <h2>{{ $data['total_course'] }}</h2>
                @if ($data['total_course_new'] > 0)
                    <span class="crdbg_3">New {{ $data['total_course_new'] }}</span>
                @endif
            </div>
            <div class="card_dash_right">
                <img src="{{asset('asse/images/dashboard/online-course.svg')}}" alt="">
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-6 col-md-6">
        <div class="card_dash">
            <div class="card_dash_left">
                <h5>Total User Aktif</h5>
                <h2>{{ $data['total_user'] }}</h2>                
            </div>
            <div class="card_dash_right">
                <img src="{{asset('img/activeuser.png')}}" alt="">
            </div>
        </div>
    </div>        
    <div class="col-xl-4 col-lg-6 col-md-6">
        <div class="card_dash">
            <div class="card_dash_left">
                <h5>Total Publish Certificate</h5>
                <h2>{{$data['total_certificate']}}</h2>                
            </div>
            <div class="card_dash_right">
                <img src="{{asset('asse/images/cerificate_center/certicon.svg')}}" alt="">
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-xl-8 col-lg-8 col-md-8" style="min-height: 50vh;">
        <div class="row mt-30">
            <div class="col-md-12">
                <form action="#" id="my-form" method="get" novalidate="novalidate">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="ui search focus">
                                <div class="ui hj145 dropdown prompt srch_explore selection" style="width:100%">
                                    <select class="prompt srch_explore" id="month" name="month">
                                        <option value="All" {{ ($month_filter == 'All') ? 'selected' : '' }}>Data All</option>
                                        @foreach ($month as $key => $item)
                                            <option value="{{ $key }}" {{ ($key == ($month_filter=='All' ? 'All' : $month_filter)) ? 'selected' : '' }}>{{ $item }}</option>
                                        @endforeach
                                    </select>
                                    <i class="dropdown icon"></i>
                                    <div class="default text">Data All</div>
                                    <div class="menu" tabindex="-1">
                                        @foreach ($month as $key => $item)
                                            <div class="item" data-value="{{$key}}">{{$item}}</div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="ui search focus">
                                <div class="ui hj145 dropdown prompt srch_explore selection" style="width:100%">
                                    <select class="prompt srch_explore" id="year" name="year">
                                        <option value="All" {{ ($year_filter == 'All') ? 'selected' : '' }}>Data All</option>
                                        @foreach ($year as $key => $item)
                                            <option value="{{ $item }}" {{ ($item == ($year_filter=='All' ? 'All' : $year_filter)) ? 'selected' : '' }}>{{ $item }}</option>
                                        @endforeach
                                    </select>
                                    <i class="dropdown icon"></i>
                                    <div class="default text">Data All</div>
                                    <div class="menu" tabindex="-1">
                                        @foreach ($year as $key => $item)
                                            <div class="item" data-value="{{$item}}">{{$item}}</div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <button type="submit" class="btn btn-danger wrn-btn" id="btn-submit"><i class="fa fa-search"></i> Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="section3125 mt-50">
            <h4 class="item_title">Pembelajaran Popular</h4>
            <a href="{{url('course/list')}}" class="see150">See all</a>
            <div class="la5lo1">
                <div class="owl-carousel featured_courses owl-theme owl-loaded owl-drag">                 
                    <div class="owl-stage-outer">
                        <div class="owl-stage" style="transform: translate3d(-309px, 0px, 0px); transition: all 0.25s ease 0s; width: 2479px;">
                            @foreach ($data['popular_course'] as $key=>$item)
                            <div class="owl-item {{$key <= 2 ? 'active' : ''}}" style="width: 289.767px; margin-right: 20px;">
                                <div class="item">
                                    <div class="fcrse_1 mb-20">
                                        <a href="{{ url('course/view?id='.$item->id) }}" class="fcrse_img">
                                            <img src="{{ url('storage/'.$item->image) }}" alt="">                                            
                                        </a>
                                        <div class="fcrse_content">                                            
                                            <div class="vdtodt">
                                                <span class="vdt14">{{countCourseUser($item->id)}} Users</span>
                                                <span class="vdt14">{{countCourseUser($item->id,'review')}} Review</span>
                                            </div>
                                            <a href="{{ url('course/view?id='.$item->id) }}" class="crse14s">{{ $item->title }}</a>
                                            <a href="{{ url('course/view?id='.$item->id) }}" class="crse-cate">{{ $item->category }}</a>                                            
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach                                                 
                        </div>
                    </div>
                    <div class="owl-nav">
                        <button type="button" role="presentation" class="owl-prev"><i class="uil uil-angle-left"></i></button>
                        <button type="button" role="presentation" class="owl-next"><i class="uil uil-angle-right"></i></button>
                    </div>
                    <div class="owl-dots disabled"></div>
                </div>
            </div>
        </div>
        <div class="section3125 mt-50">
            <div class="top_countries mt-30">
                <div class="top_countries_title">
                    <h2>Tabel Monitoring Efektivitas Pembelajaran {{config('app.name')}}</h2>
                </div>
                <div class="statement_content">
                    <table class="table ucp-table">
                        <thead class="thead-s">
                            <tr>
                                <th>#</th>
                                <th>Judul</th>
                                <th class="text-center">Jumlah Akses</th>
                                <th class="text-center">
                                    Grafik<br>
                                    <span class="badge badge-success">Rata2 nilai pre-test</span>
                                    <span class="badge badge-warning">Rata2 nilai post-test</span>
                                </th>
                                <th>Peningkatan Pemahaman</th>
                            </tr>                
                        </thead>
                        <tbody>
                            @foreach ($data['all_course'] as $key=>$item)
                                @php
                                    $total = sumTotalLearnByGroupUser($item->id,'total');
                                    $pre = ceil(sumTotalLearnByGroupUser($item->id,'avgpre'));
                                    $post = ceil(sumTotalLearnByGroupUser($item->id,'avgpost'));
                                    $peningkatan = ceil(sumTotalLearnByGroupUser($item->id,'peningkatan'));
                                @endphp
                                <tr>
                                    <td>{{$key+1}}</td>
                                    <td>{{$item->title}}</td>
                                    <td class="text-center">{{countCourseUser($item->id,'course')}}</td>
                                    <td>
                                        @if (!empty($total))
                                        <div class="progress">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated progress-bar-success" role="progressbar" style="width: {{ $pre }}%;background-color:#28a745 !important;" aria-valuenow="{{ $pre }}" aria-valuemin="0" aria-valuemax="100">{{ $pre }}</div>
                                            <div class="progress-bar progress-bar-striped progress-bar-animated progress-bar-warning" role="progressbar" style="width: {{ $post }}%;background-color:#ffc107 !important;" aria-valuenow="{{ $post }}" aria-valuemin="0" aria-valuemax="100">{{ $post }}</div>
                                        </div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            if($post == $pre){
                                                echo '<i class="uil uil-arrows-h fa-2x" style="color: black"></i>';
                                            }else if($post > $pre){
                                                echo '<i class="fa fa-arrow-up fa-2x" style="color: limegreen"></i> Naik '.$peningkatan.' Point';
                                            }else{
                                                echo '<i class="fa fa-arrow-down fa-2x" style="color: indianred"></i> Turun '.abs($peningkatan).' Point';
                                            }
                                        @endphp
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>            
        </div>
        <div class="section3125 mt-50">
            <h4 class="item_title">User Popular</h4>
            <div class="la5lo1">
                <div class="owl-carousel featured_courses owl-theme owl-loaded owl-drag">                 
                    <div class="owl-stage-outer">
                        <div class="owl-stage" style="transform: translate3d(-309px, 0px, 0px); transition: all 0.25s ease 0s; width: 2479px;">
                            @foreach ($data['user_course'] as $key=>$item)
                            <div class="owl-item {{$key <= 2 ? 'active' : ''}}" style="width: 289.767px; margin-right: 20px;">
                                <div class="item">
                                    <div class="fcrse_1 mb-20">
                                        <div class="tutor_img">
                                            <a href="javascript:void(0)"><img src="{{getProfilePhotoPath($item)}}" alt=""></a>											
                                        </div>
                                        <div class="tutor_content_dt">
                                            <div class="tutor150">
                                                <a href="javascript:void(0)" class="tutor_name">{{$item->name}}</a>
                                                <div class="mef78" title="Verify">
                                                    <i class="uil uil-check-circle"></i>
                                                </div>
                                            </div>
                                            <div class="tutor_cate">{{$item->position ? $item->position : '-'}}</div>                                            
                                            <div class="tut1250">
                                                <span class="vdt15">{{userCourse($item->id,'review')}} Review</span>
                                                <span class="vdt15">{{userCourse($item->id,'course')}} Courses</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach                                                 
                        </div>
                    </div>
                    <div class="owl-nav">
                        <button type="button" role="presentation" class="owl-prev"><i class="uil uil-angle-left"></i></button>
                        <button type="button" role="presentation" class="owl-next"><i class="uil uil-angle-right"></i></button>
                    </div>
                    <div class="owl-dots disabled"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-4 col-md-4">
        <div class="fcrse_3 mt-30">
            <div class="cater_ttle">
                <h4><i class="fa fa-trophy" style="color: gold"></i> Peserta Terbaik {{ config('app.name') }} <i class="fa fa-trophy" style="color: gold"></i></h4>
            </div>
            <div class="live_text">    
                <div class="my_courses_tabs" style="margin-top:0px !important;">
                    <ul class="nav nav-pills my_crse_nav_trohpy" id="pills-tab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="pills-my-courses-tab" data-toggle="pill" href="#pills-my-courses" role="tab" aria-controls="pills-my-courses" aria-selected="true">Hari Ini</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-my-purchases-tab" data-toggle="pill" href="#pills-my-purchases" role="tab" aria-controls="pills-my-purchases" aria-selected="false">Minggu Ini</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="pills-upcoming-courses-tab" data-toggle="pill" href="#pills-upcoming-courses" role="tab" aria-controls="pills-upcoming-courses" aria-selected="false">Bulan Ini</a>
                        </li>                    
                    </ul>   
                    <div class="tab-content" id="pills-tabContent">
                        <div class="tab-pane fade show active" id="pills-my-courses" role="tabpanel">
                            <ul class="allcate15 mt-2">
                                @foreach ($data['best_people_now'] as $key=>$item)
                                <li>
                                    <div class="ct_item">
                                        <div class="profile_link">
                                            <img src="{{ getProfilePhotoPath($item->user) }}" alt="">
                                            <div class="pd_content">
                                                <div class="rhte85">
                                                    <h6>{{ $item->user->name }}</h6>
                                                </div>
                                                <div class="rhte85">
                                                    {{ $item->user->position }}
                                                </div>
                                                <span>{{ $item->course->title }}</span>
                                            </div>							
                                        </div>
                                    
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="tab-pane fade show" id="pills-my-purchases" role="tabpanel">
                            <ul class="allcate15 mt-2">
                                @foreach ($data['best_people_weekly'] as $key=>$item)
                                <li>
                                    <div class="ct_item">
                                        <div class="profile_link">
                                            <img src="{{ getProfilePhotoPath($item->user) }}" alt="">
                                            <div class="pd_content">
                                                <div class="rhte85">
                                                    <h6>{{ $item->user->name }}</h6>
                                                </div>
                                                <div class="rhte85">
                                                    {{ $item->user->position }}
                                                </div>
                                                <span>{{ $item->course->title }}</span>
                                            </div>							
                                        </div>
                                    
                                    </div>
                                </li>
                                @endforeach                             
                            </ul>
                        </div>
                        <div class="tab-pane fade show" id="pills-upcoming-courses" role="tabpanel">
                            <ul class="allcate15 mt-2">
                                @foreach ($data['best_people_month'] as $key=>$item)
                                <li>
                                    <div class="ct_item">
                                        <div class="profile_link">
                                            <img src="{{ getProfilePhotoPath($item->user) }}" alt="">
                                            <div class="pd_content">
                                                <div class="rhte85">
                                                    <h6>{{ $item->user->name }}</h6>
                                                </div>
                                                <div class="rhte85">
                                                    {{ $item->user->position }}
                                                </div>
                                                <span>{{ $item->course->title }}</span>
                                            </div>							
                                        </div>
                                    
                                    </div>
                                </li>
                                @endforeach                           
                            </ul>
                        </div>    
                    </div>  
                </div>                                         
            </div>
        </div>
        <div class="get1452">
            <h4>Statistik Pengunjung {{ config('app.name') }}</h4>
            <p>
                <div class="mb-1 text-white" style="font-size: 16px;">Hari Ini : {{$data['visit_now']}}</div>
                <div class="mb-1 text-white" style="font-size: 16px;">Bulan Ini : {{$data['visit_month']}}</div>
                <div class="mb-1 text-white" style="font-size: 16px;">Total : {{$data['visit_all']}}</div>
            </p>
        </div>
    </div>
</div>
@endsection

@section('css')

@endsection

@section('js')
    <script>
        $('.featured_courses').owlCarousel({
            items:10,
            loop:false,
            margin:20,
            nav:true,
            dots:false,
            navText: ["<i class='uil uil-angle-left'></i>", "<i class='uil uil-angle-right'></i>"],
            responsive:{
                0:{
                    items:1
                },
                600:{
                    items:2
                },
                1000:{
                    items:1
                },
                1200:{
                    items:2
                },
                1400:{
                    items:3
                }
            }
        });
    </script>
@endsection