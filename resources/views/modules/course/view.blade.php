@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
<div class="_216b01">
    <div class="container-fluid">			
        <div class="row">
            <div class="col-lg-12">
                <div class="section3125">
                    <div class="row justify-content-center">						
                        <div class="col-xl-4 col-lg-5 col-md-6">						
                            <div class="preview_video">						
                                <a href="javascript:void(0)" class="fcrse_img">
                                    <img src="{{ url('storage/'.$course->image) }}" alt=""> 
                                    @if (getDiffInDays($course->created_at) <= 3)
                                        <div class="course-overlay">
                                            <div class="badge_seller">New</div>
                                        </div>
                                    @endif                               
                                </a>
                            </div>
                            <div class="_215b10">		
                                <a href="javascript:void(0)" class="_215b11">										
                                    <i class="uil uil-eye"></i><span>{{ countCourseUser($course->id) }} peserta</span>
                                </a>
                                <a href="javascript:void(0)" class="_215b12" onclick="like('like','{{$course->id}}')">										
                                    <i class="uil uil-thumbs-up"></i><span>{{ count($course->courseLike) }} peserta</span>
                                </a>
                                <a href="javascript:void(0)" class="_215b13" onclick="like('unlike','{{$course->id}}')">										
                                    <i class="uil uil-thumbs-down"></i><span>{{ count($course->courseUnLike) }} peserta</span>
                                </a>
                            </div>
                        </div>
                        <div class="col-xl-8 col-lg-7 col-md-6">
                            <div class="_215b03">
                                <h2>{{ $course->title }}</h2>
                                <span class="_215b04"><?php echo nl2br($course->description) ?></span>
                            </div>
                            <div class="_215b05">
                                {!! rateCourse($course->id) !!}
                                ({{ userRateCourse($course->id) }} timbal balik)
                            </div>
                            <div class="_215b06">										
                                <div class="_215b07">										
                                    <span><i class="uil uil-clock-eight"></i></span>
                                    {{ intervalTime($course->created_at) }}
                                </div>
                                <div class="_215b08">										
                                    <span><i class="uil uil-user"></i> {{ countCourseUser($course->id) }} peserta</span>                                    
                                </div>
                            </div>
                            <ul class="_215b31">										
                                <li>
                                    <button class="btn_adcart">{!! actionWithCourse($course->id) !!}</button>
                                </li>
                            </ul>
                        </div>							
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="_215b15 _byt1458">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">                
                <div class="course_tabs">
                    <nav>
                        <div class="nav nav-tabs tab_crse justify-content-center" id="nav-tab" role="tablist">
                            <a class="nav-item nav-link" id="nav-about-tab" data-toggle="tab" href="#nav-about" role="tab" aria-selected="true">Tentang</a>
                            <a class="nav-item nav-link {{ request('tab') == 'reviews' ? '' : 'active' }}" id="nav-courses-tab" data-toggle="tab" href="#nav-courses" role="tab" aria-selected="{{ request('tab') == 'reviews' ? 'false' : 'true' }}">Isi Pelatihan</a>
                            <a class="nav-item nav-link {{ request('tab') == 'reviews' ? 'active' : '' }}" id="nav-reviews-tab" data-toggle="tab" href="#nav-reviews" role="tab" aria-selected="{{ request('tab') == 'reviews' ? 'true' : 'false' }}">Ulasan</a>
                            <a class="nav-item nav-link" id="nav-comment-tab" data-toggle="tab" href="#nav-comment" role="tab" aria-selected="false">Komentar</a>
                        </div>
                    </nav>						
                </div>
            </div>
        </div>
    </div>
</div>
<div class="_215b17" style="min-height: 60vh;">
    <div class="container-fluid">
        <div class="row">
            @include('layouts.notification')
            <div class="col-lg-12">
                <div class="course_tab_content">
                    <div class="tab-content" id="nav-tabContent">
                        <div class="tab-pane fade" id="nav-about" role="tabpanel">
                            <div class="_htg451">
                                <div class="_htg452">
                                    <h3>Deskripsi</h3>
                                    <p><?php echo nl2br($course->description) ?></p>
                                </div>                       
                            </div>                          
                        </div>
                        <div class="tab-pane fade {{ request('tab') == 'reviews' ? '' : 'show active' }}" id="nav-courses" role="tabpanel">
                            <div class="crse_content">
                                <h3>Isi Pelatihan</h3>
                                <div class="_112456">
                                    <ul class="accordion-expand-holder">
                                        <li><span class="accordion-expand-all _d1452">Buka semua</span></li>
                                        <li><span class="_fgr123"> {{ $data['total_content'] }} materi</span></li>
                                    </ul>
                                </div>
                                <div id="accordion" class="ui-accordion ui-widget ui-helper-reset">
                                    <a href="javascript:void(0)" class="accordion-header ui-accordion-header ui-helper-reset ui-state-default ui-accordion-icons ui-corner-all">                                                
                                        <div class="section-header-left">
                                            <span class="section-title-wrapper">
                                                <i class='uil uil-file-alt crse_icon'></i>
                                                <span class="section-title-text">Pre Test</span>
                                                @if ($cu && !is_null($cu->score_pre))
                                                    <i class="fas fa-check-square text-success"></i>
                                                @endif
                                            </span>
                                        </div>
                                    </a>
                                    @foreach ($data['lectures'] as $key => $item)
                                        <a href="javascript:void(0)" class="accordion-header ui-accordion-header ui-helper-reset ui-state-default ui-accordion-icons ui-corner-all">                                                
                                            <div class="section-header-left">
                                                <span class="section-title-wrapper">
                                                    <i class='uil uil-presentation-play crse_icon'></i>
                                                    <span class="section-title-text">{{ $item['title'] }}</span>
                                                    @if ($cu && $course->type == 'Many' && (($item['has_quiz'] && in_array($item['id'], $quiz_finishes)) || !$item['has_quiz']) )
                                                        <i class="fas fa-check-square text-primary"></i>
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="section-header-right">
                                                <span class="num-items-in-section">{{ count($item['contents']) }} materi</span>
                                                <span class="section-header-length"></span>
                                            </div>
                                        </a>
                                        <div class="ui-accordion-content ui-helper-reset ui-widget-content ui-corner-bottom">
                                            @foreach ($item['contents'] as $key => $element)
                                                <div class="lecture-container">
                                                    <div class="left-content">
                                                        &nbsp;&nbsp;&nbsp;<i class='uil {{ getIconFileType($element['type']) }} icon_142'></i>
                                                        <div class="top">
                                                            <div class="title">
                                                                {{ $element['title'] }}
                                                                @if (in_array($element['id'], $content_views))
                                                                    <i class="fas fa-check-square text-success ml-1"></i>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="details">
                                                        @if ($element['duration_iframe'])
                                                            {{-- <a href="#" class="preview-text">Pratinjau</a> --}}
                                                            <span class="content-summary">{{ gmdate('H:i', $element['duration_iframe']) }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                            @if ($course->type == 'Many' && $item['has_quiz'])
                                                <div class="lecture-container">
                                                    <div class="left-content">
                                                        <i class='uil uil-file-alt icon_142'></i>
                                                        <div class="top">
                                                            <div class="title">
                                                                Kuis
                                                                @if (in_array($item['id'], $quiz_finishes))
                                                                    <i class="fas fa-check-square text-success ml-1"></i>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="details">
                                                        
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                    <a href="javascript:void(0)" class="accordion-header ui-accordion-header ui-helper-reset ui-state-default ui-accordion-icons ui-corner-all">                                                
                                        <div class="section-header-left">
                                            <span class="section-title-wrapper">
                                                <i class='uil uil-file-alt crse_icon'></i>
                                                <span class="section-title-text">Post Test</span>
                                                @if ($cu && !is_null($cu->score_post) && (($course->type == 'Many' && $cu->exam_result_post == 'Lulus') || $course->type == 'One'))
                                                    <i class="fas fa-check-square text-success"></i>
                                                @endif
                                            </span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade {{ request('tab') == 'reviews' ? 'show active' : '' }}" id="nav-reviews" role="tabpanel">
                            <div class="student_reviews">
                                <div class="row">
                                    <div class="col-lg-5">
                                        <div class="reviews_left">
                                            <h3>Timbal Balik Peserta</h3>
                                            <div class="total_rating">
                                                <div class="_rate001">{!! rateCourse($course->id,true) !!}</div>                                                     
                                                <div class="rating-box">
                                                    {{valueRate(rateCourse($course->id,true))}}
                                                </div>
                                                <div class="_rate002">Rating Pelatihan</div>   
                                            </div>
                                            <div class="_rate003">
                                                <div class="_rate004 rating-filter" data-rating="5">
                                                    <div class="progress progress1">
                                                        <div class="progress-bar" style="width: {{rateCourseProgres($course->id,5)}}%" role="progressbar" aria-valuenow="{{rateCourseProgres($course->id,5)}}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <div class="rating-box">
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                    </div>
                                                </div>
                                                <div class="_rate004 rating-filter" data-rating="4">
                                                    <div class="progress progress1">
                                                        <div class="progress-bar" style="width: {{rateCourseProgres($course->id,4)}}%" role="progressbar" aria-valuenow="{{rateCourseProgres($course->id,4)}}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <div class="rating-box">
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                    </div>
                                                </div>
                                                <div class="_rate004 rating-filter" data-rating="3">
                                                    <div class="progress progress1">
                                                        <div class="progress-bar" style="width: {{rateCourseProgres($course->id,3)}}%" role="progressbar" aria-valuenow="{{rateCourseProgres($course->id,3)}}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <div class="rating-box">
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                    </div>
                                                </div>
                                                <div class="_rate004 rating-filter" data-rating="2">
                                                    <div class="progress progress1">
                                                        <div class="progress-bar" style="width: {{rateCourseProgres($course->id,2)}}%" role="progressbar" aria-valuenow="{{rateCourseProgres($course->id,2)}}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <div class="rating-box">
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                    </div>
                                                </div>
                                                <div class="_rate004 rating-filter" data-rating="1">
                                                    <div class="progress progress1">
                                                        <div class="progress-bar" style="width: {{rateCourseProgres($course->id,1)}}%" role="progressbar" aria-valuenow="{{rateCourseProgres($course->id,1)}}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                    <div class="rating-box">
                                                        <span class="rating-star full-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                        <span class="rating-star empty-star"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>                                              
                                    </div>
                                    <div class="col-lg-7">
                                        <div class="review_right">
                                            <div class="review_right_heading">
                                                <h3>Ulasan</h3>
                                                <div class="review_filter">
                                                    <div id="reviews-filter" class="d-flex align-items-center">
                                                        <label for="reviews_filter_rating" class="mb-0 mr-2">Filter berdasarkan rating:</label>
                                                        <select name="reviews_filter_rating" id="reviews_filter_rating" class="form-control form-control-sm" style="max-width: 160px;">
                                                            <option value="">Semua</option>
                                                            <option value="5">5 Bintang</option>
                                                            <option value="4">4 Bintang</option>
                                                            <option value="3">3 Bintang</option>
                                                            <option value="2">2 Bintang</option>
                                                            <option value="1">1 Bintang</option>
                                                        </select>
                                                        <button id="reset-rating-filter" type="button" class="btn btn-sm btn-outline-secondary ml-2 d-none">remove rating filters</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="review_all120">
                                            @foreach ($course->courseUser as $item)
                                            <div class="review_item" data-rating="{{ floor($item->rating) }}">
                                                <div class="review_usr_dt">
                                                    <img src="{{getProfilePhotoPath($item->user)}}" alt="">
                                                    <div class="rv1458">
                                                        <h4 class="tutor_name1">{{$item->feedback_secret == true ? nameSecret($item->user->name) : $item->user->name}}</h4>
                                                        <span class="time_145">
                                                            {{ intervalTime($item->feedback_at) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="rating-box mt-20">
                                                    {{ valueRate(floor($item->rating)) }}
                                                </div>
                                                <p class="rvds10">
                                                    {{$item->feedback}}
                                                </p>
                                            </div>
                                            @endforeach
                                            <div id="no-reviews-alert" class="alert alert-info d-none">Belum ada ulasan untuk rating ini.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="nav-comment" role="tabpanel">
                            <div class="container bootdey">
                                <div class="col-md-12 bootstrap snippets">
                                    <div class="panel">
                                        <div class="panel-body">
                                            {!! Form::open(['url' => 'course/comment', 'method' => 'post', 'id' => 'my-form']) !!}
                                            {!! Form::hidden('id', $course->id) !!}
                                            <textarea required class="form-control" name="comment" rows="2" placeholder="Apa pendapat anda?"></textarea>
                                            <div class="mar-top clearfix">
                                                <button class="btn btn-sm btn-primary pull-right" type="submit"><i class="fa fa-pencil fa-fw"></i> Bagikan</button>
                                            </div>
                                            {!! Form::close() !!}
                                        </div>
                                    </div>
                                    <div class="panel">
                                        <div class="panel-body">
                                            <!-- Newsfeed Content -->
                                            <!--===================================================-->
                                            @foreach ($comment as $key=>$item)
                                            <div class="media-block">
                                                <a class="media-left" href="javascript:void(0)"><img class="img-circle img-sm" alt="Profile Picture" src="{{getProfilePhotoPath($item->user)}}"></a>
                                                <div class="media-body">
                                                    <div class="mar-btm">
                                                        <a href="javascript:void(0)" class="btn-link text-semibold media-heading box-inline">{{$item->user->name}}</a>
                                                        <p class="text-muted text-sm"><i class="fa fa-globe fa-lg"></i> - dari Web - {{ intervalTime($item->created_at) }}</p>
                                                    </div>
                                                    <p>
                                                        <?php echo nl2br($item->comment) ?>
                                                    </p>
                                                    <div class="pad-ver">
                                                    {{-- <div class="btn-group">
                                                        <a class="btn btn-sm btn-default btn-hover-success" href="javascript:void(0)"><i class="fa fa-thumbs-up"></i></a>
                                                        <a class="btn btn-sm btn-default btn-hover-danger" href="javascript:void(0)"><i class="fa fa-thumbs-down"></i></a>
                                                    </div>
                                                    <a class="btn btn-sm btn-default btn-hover-primary" href="#">Komentar</a> --}}
                                                    </div>
                                                    <hr>
                                                    <!-- Comments -->
                                                    {{-- <div>
                                                        <div class="media-block">
                                                            <a class="media-left" href="#"><img class="img-circle img-sm" alt="Profile Picture" src="https://bootdey.com/img/Content/avatar/avatar2.png"></a>
                                                            <div class="media-body">
                                                            <div class="mar-btm">
                                                                <a href="#" class="btn-link text-semibold media-heading box-inline">Bobby Marz</a>
                                                                <p class="text-muted text-sm"><i class="fa fa-mobile fa-lg"></i> - From Mobile - 7 min ago</p>
                                                            </div>
                                                            <p>Sed diam nonummy nibh euismod tincidunt ut laoreet dolore magna aliquam erat volutpat. Ut wisi enim ad minim veniam, quis nostrud exerci tation ullamcorper suscipit lobortis nisl ut aliquip ex ea commodo consequat.</p>
                                                            <div class="pad-ver">
                                                                <div class="btn-group">
                                                                <a class="btn btn-sm btn-default btn-hover-success active" href="#"><i class="fa fa-thumbs-up"></i> You Like it</a>
                                                                <a class="btn btn-sm btn-default btn-hover-danger" href="#"><i class="fa fa-thumbs-down"></i></a>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                            </div>
                                                        </div>                                                
                                                    </div> --}}
                                                </div>
                                            </div>
                                            @endforeach
                                            <!--===================================================-->
                                            <!-- End Newsfeed Content -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>  
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="{{ asset('css/star-rating.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
    <style>

        .img-sm {
            width: 46px;
            height: 46px;
        }

        .panel {
            box-shadow: 0 2px 0 rgba(0,0,0,0.075);
            border-radius: 0;
            border: 0;
            margin-bottom: 15px;
        }

        .panel .panel-footer, .panel>:last-child {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
        }

        .panel .panel-heading, .panel>:first-child {
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }

        .panel-body {
            padding: 25px 20px;
        }


        .media-block .media-left {
            display: block;
            float: left;
            margin-right:10px;
        }

        .media-block .media-right {
            float: right
        }

        .media-block .media-body {
            display: block;
            overflow: hidden;
            width: auto
        }

        .middle .media-left,
        .middle .media-right,
        .middle .media-body {
            vertical-align: middle
        }

        .thumbnail {
            border-radius: 0;
            border-color: #e9e9e9
        }

        .tag.tag-sm, .btn-group-sm>.tag {
            padding: 5px 10px;
        }

        .tag:not(.label) {
            background-color: #fff;
            padding: 6px 12px;
            border-radius: 2px;
            border: 1px solid #cdd6e1;
            font-size: 12px;
            line-height: 1.42857;
            vertical-align: middle;
            -webkit-transition: all .15s;
            transition: all .15s;
        }
        .text-muted, a.text-muted:hover, a.text-muted:focus {
            color: #acacac;
        }
        .text-sm {
            font-size: 0.9em;
        }
        .text-5x, .text-4x, .text-5x, .text-2x, .text-lg, .text-sm, .text-xs {
            line-height: 1.25;
        }

        .btn-trans {
            background-color: transparent;
            border-color: transparent;
            color: #929292;
        }

        .btn-icon {
            padding-left: 9px;
            padding-right: 9px;
        }

        .btn-sm, .btn-group-sm>.btn, .btn-icon.btn-sm {
            padding: 5px 10px !important;
        }

        .mar-top {
            margin-top: 15px;
        }

        /* Clickable rating rows on the left */
        .rating-filter { cursor: pointer; }
        .rating-filter.active {
            outline: 2px solid #007bff;
            border-radius: 4px;
            padding: 4px;
        }
    </style>
@endsection

@section('js')
    <script src="{{ asset('js/star-rating.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        $( document ).ready(function(){
            $('.wrapper').addClass('_bg4586');
            $('#container-main').removeClass('container-fluid');

            // Keep "Ulasan" tab active when requested via hash
            if (window.location.hash === '#nav-reviews') {
                $('#nav-reviews-tab').tab('show');
            }

            // Client-side filter without navigation
            const $items = $('.review_all120 .review_item');
            const $noAlert = $('#no-reviews-alert');

            function filterReviews(val) {
                const valNum = parseInt(val, 10);
                let visible = 0;
                $items.each(function() {
                    // Compute rating from rendered stars to match what the user sees
                    const countStars = $(this).find('.rating-box .full-star').length;
                    const attrRating = parseInt($(this).attr('data-rating'), 10);
                    const r = (countStars && !isNaN(countStars)) ? countStars : attrRating;

                    if (!val || val === '') {
                        $(this).show();
                        visible++;
                    } else if (!isNaN(valNum) && r === valNum) {
                        $(this).show();
                        visible++;
                    } else {
                        $(this).hide();
                    }
                });
                if (visible === 0) {
                    $noAlert.removeClass('d-none');
                } else {
                    $noAlert.addClass('d-none');
                }
                // ensure the reviews tab stays active
                $('#nav-reviews-tab').tab('show');
            }

            // Filtering helpers: active state and reset visibility
            function setActiveRatingRow(val) {
                const $rows = $('.reviews_left .rating-filter');
                $rows.removeClass('active');
                const n = parseInt(val, 10);
                if (!isNaN(n)) {
                    $rows.filter('[data-rating="'+n+'"]').addClass('active');
                }
            }
            function showResetButton(show) {
                const $btn = $('#reset-rating-filter');
                if (!$btn.length) return;
                if (show) { $btn.removeClass('d-none'); } else { $btn.addClass('d-none'); }
            }
            function applyFilterFromValue(val) {
                filterReviews(val);
                setActiveRatingRow(val);
                showResetButton(!!val);
                const $select = $('#reviews_filter_rating');
                if ($select.length) { $select.val(val || ''); }
                // keep reviews tab visible
                $('#nav-reviews-tab').tab('show');
            }

            // Bind change and apply initial state without navigation
            // Backward-compatible binding for both new and legacy controls
            function bindFilterControl() {
                const $selectPrimary = $('#reviews_filter_rating');
                const $selectLegacy = $('select[name="filter_rating"]');

                if ($selectPrimary.length) {
                    $selectPrimary.on('change', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        applyFilterFromValue($(this).val());
                    });
                    applyFilterFromValue($selectPrimary.val());
                } else if ($selectLegacy.length) {
                    // prevent legacy form submissions if present
                    $('#reviews-filter-form').on('submit', function(e) { e.preventDefault(); });
                    $selectLegacy.on('change', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        applyFilterFromValue($(this).val());
                    });
                    applyFilterFromValue($selectLegacy.val());
                } else {
                    // no controls found, show all reviews by default
                    applyFilterFromValue('');
                }

                // Bind clickable rating rows on the left side
                $('.reviews_left .rating-filter').on('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const val = String($(this).data('rating') || '');
                    applyFilterFromValue(val);
                });

                // Bind reset button
                $('#reset-rating-filter').on('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    applyFilterFromValue('');
                });
            }
            bindFilterControl();
        });

        function querySearch(term) {
            location.href = '{{ url('course/list?q=') }}'+term;
        }

        function like(type,id){
            $.ajax({
                url: '{{ url('course/like') }}',
                type: 'post',
                data: {
                    id: id,
                    type: type
                },
                success: function(data) {
                    if (data.status == true) {
                        location.reload();
                    }
                }, 
                error: function(exception) {
                    swalWithBootstrapButtons.fire({
                        title: 'Gagal',
                        text: 'Error, '+exception.statusText,
                        icon: 'error',
                    });
                }
            });           
        }

    </script>
@endsection
