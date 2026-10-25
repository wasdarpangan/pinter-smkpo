@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @include('partials.verify_email_banner')
    <div class="row">
        @include('layouts.notification')
    </div>
    <div class="row">
        <div class="col-lg-12">
            <h2 class="st_title mb-0"><i class="uil uil-apps"></i> Dashboard</h2>
        </div>
        <div class="col-xl-6 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>Total Pembelajaran Tersedia</h5>
                    <h2>{{ $data['total_course'] }}</h2>
                    @if ($data['total_course_new'] > 0)
                        <span class="crdbg_3">New {{ $data['total_course_new'] }}</span>
                    @endif
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/dashboard/online-course.svg') }}" alt="">
                </div>
            </div>
        </div>
        <div class="col-xl-6 col-lg-6 col-md-6">
            <div class="card_dash">
                <div class="card_dash_left">
                    <h5>Total Pembelajaran Anda</h5>
                    <h2>{{ $data['total_mycourse'] }}</h2>
                    @if ($data['total_mycourse_new'] > 0)
                        <span class="crdbg_4">New {{ $data['total_mycourse_new'] }}</span>
                    @endif
                </div>
                <div class="card_dash_right">
                    <img src="{{ asset('asse/images/dashboard/knowledge.svg') }}" alt="">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-xl-8 col-lg-8 col-md-8" style="min-height: 50vh;">
            <div class="row">
                <div class="col-xl-6 col-lg-6 col-md-6">
                    <div class="section3125 mt-30">
                        <h4 class="item_title">Latest Courses</h4>
                        <div class="la5lo1">
                            <div class="owl-carousel courses_performance owl-theme owl-loaded owl-drag">
                                <div class="owl-stage-outer">
                                    <div class="owl-stage"
                                        style="transform: translate3d(0px, 0px, 0px); transition: all 0s ease 0s; width: 1253px;">
                                        @foreach ($data['last_course'] as $key => $item)
                                            <div class="owl-item {{ $key == 0 ? 'active' : '' }}"
                                                style="width: 387.462px; margin-right: 30px;">
                                                <div class="item">
                                                    <div class="fcrse_1">
                                                        <a href="javascript:void(0);" class="fcrse_img">
                                                            <img src="{{ url('storage/' . $item->image) }}" alt="">
                                                            <div class="course-overlay"></div>
                                                        </a>
                                                        <div class="fcrse_content">
                                                            <div class="vdtodt">
                                                                <span
                                                                    class="vdt14">{{ intervalTime($item->created_at) }}</span>
                                                            </div>
                                                            <a href="{{ url('course/view?id=' . $item->c_id) }}"
                                                                class="crsedt145 mt-15">{{ $item->title }}</a>
                                                            {{-- <div class="allvperf">
                                                        <div class="crse-perf-left">Nilai Pre</div>
                                                        <div class="crse-perf-right">0</div>
                                                    </div>
                                                    <div class="allvperf">
                                                        <div class="crse-perf-left">Nilai Pos</div>
                                                        <div class="crse-perf-right">0</div>
                                                    </div>
                                                    <div class="auth1lnkprce">
                                                        <a href="javascript:void(0);" class="cr1fot50">Lanjutkan Pembelajaran</a>                                                        
                                                    </div> --}}
                                                            <p class="news_des45">
                                                                <?php echo nl2br($item->description); ?>
                                                            </p>
                                                            <div class="auth1lnkprce">
                                                                <a href="{{ url('course/view?id=' . $item->c_id) }}"
                                                                    class="cr1fot50">Detail</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="owl-nav">
                                    <button type="button" role="presentation" class="owl-prev disabled"><i
                                            class="uil uil-angle-left"></i></button>
                                    <button type="button" role="presentation" class="owl-next"><i
                                            class="uil uil-angle-right"></i></button>
                                </div>
                                <div class="owl-dots disabled"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-6 col-md-6">
                    <div class="section3125 mt-30">
                        <h4 class="item_title">New Course</h4>
                        <div class="la5lo1">
                            <div class="owl-carousel edututs_news owl-theme owl-loaded owl-drag">
                                <div class="owl-stage-outer">
                                    <div class="owl-stage"
                                        style="transform: translate3d(0px, 0px, 0px); transition: all 0s ease 0s; width: 1253px;">
                                        @foreach ($data['new_course'] as $key => $item)
                                            <div class="owl-item {{ $key == 0 ? 'active' : '' }}"
                                                style="width: 387.462px; margin-right: 30px;">
                                                <div class="item">
                                                    <div class="fcrse_1">
                                                        <a href="{{ url('course/view?id=' . $item->id) }}"
                                                            class="fcrse_img">
                                                            <img src="{{ url('storage/' . $item->image) }}" alt="">
                                                            <div class="course-overlay">
                                                                <div class="badge_seller">New</div>
                                                            </div>
                                                        </a>
                                                        <div class="fcrse_content">
                                                            <a href="{{ url('course/view?id=' . $item->id) }}"
                                                                class="crsedt145 mt-15">{{ $item->title }}</a>
                                                            <p class="news_des45">
                                                                <?php echo nl2br($item->description); ?>
                                                            </p>
                                                            <div class="auth1lnkprce">
                                                                <a href="{{ url('course/view?id=' . $item->id) }}"
                                                                    class="cr1fot50">Detail</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="owl-nav">
                                    <button type="button" role="presentation" class="owl-prev disabled"><i
                                            class="uil uil-angle-left"></i></button>
                                    <button type="button" role="presentation" class="owl-next"><i
                                            class="uil uil-angle-right"></i></button>
                                </div>
                                <div class="owl-dots disabled"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-4 col-md-4">
            <div class="fcrse_2 mb-30 mt-4">
                <div class="tutor_img">
                    <a href="{{ url('profile/index') }}"><img src="{{ getProfilePhotoPath() }}" alt=""></a>
                </div>
                <div class="tutor_content_dt">
                    <div class="tutor150">
                        <a href="{{ url('profile/index') }}" class="tutor_name">{{ session('name') }}</a>
                        <div class="mef78" title="Verify">
                            <i class="uil uil-check-circle"></i>
                        </div>
                    </div>
                    <div class="tutor_cate">{{ session('position') }}</div>
                    <div class="tut1250">
                        <span class="vdt15">{{ userCourse(session('id'), 'course') }} Courses</span>
                        <span class="vdt15">{{ userCourse(session('id'), 'review') }} Review</span>
                    </div>
                    <a href="{{ url('profile/index') }}" class="prfle12link">Go To Profile</a>
                </div>
            </div>
            <div class="fcrse_3">
                <div class="cater_ttle">
                    <h4><i class="fa fa-trophy" style="color: gold"></i> Peserta Terbaik {{ config('app.name') }} <i
                            class="fa fa-trophy" style="color: gold"></i></h4>
                </div>
                <div class="live_text">
                    <div class="my_courses_tabs" style="margin-top:0px !important;">
                        <ul class="nav nav-pills my_crse_nav_trohpy" id="pills-tab" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="pills-my-courses-tab" data-toggle="pill"
                                    href="#pills-my-courses" role="tab" aria-controls="pills-my-courses"
                                    aria-selected="true">Hari Ini</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="pills-my-purchases-tab" data-toggle="pill"
                                    href="#pills-my-purchases" role="tab" aria-controls="pills-my-purchases"
                                    aria-selected="false">Minggu Ini</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="pills-upcoming-courses-tab" data-toggle="pill"
                                    href="#pills-upcoming-courses" role="tab" aria-controls="pills-upcoming-courses"
                                    aria-selected="false">Bulan Ini</a>
                            </li>
                        </ul>
                        <div class="tab-content" id="pills-tabContent">
                            <div class="tab-pane fade show active" id="pills-my-courses" role="tabpanel">
                                <ul class="allcate15 mt-2">
                                    @foreach ($data['best_people_now'] as $key => $item)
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
                                    @foreach ($data['best_people_weekly'] as $key => $item)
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
                                    @foreach ($data['best_people_month'] as $key => $item)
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
        </div>
    </div>
@endsection

@section('css')
    {{-- <link href="{{ asset('asse/css/instructor-dashboard.css') }}" rel="stylesheet">
<link href="{{ asset('asse/css/instructor_responsive.css') }}" rel="stylesheet"> --}}
    <link href="{{ asset('asse/css/jquery-steps.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">

@endsection

@section('js')
    <script src="{{ asset('asse/js/jquery-steps.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>

    <script>
        @if (!empty($data['feeback']))
            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success mb-2',
                    cancelButton: 'btn btn-outline-danger mr-2 mb-2'
                },
                buttonsStyling: false
            });

            $(document).ready(function() {
                swalWithBootstrapButtons.fire({
                    title: 'Perhatian!',
                    text: "Ada pembelajaran yang membutuhkan feedback anda, mohon untuk mengisi sebagai syarat mendapatkan sertifikat",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, mengisi',
                    cancelButtonText: 'Tidak',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '{{url('mycourse/survey?id='.$data['feeback']->id.'')}}';

                    } else if (result.dismiss === Swal.DismissReason.cancel) {
                        swalWithBootstrapButtons.fire({
                            title: "Dibatalkan",
                            text: "Proses dibatalkan!",
                            icon: "error",
                        });
                    }
                });
            });
        @endif

        $('#add-course-tab').steps({
            onFinish: function() {
                alert('Wizard Completed');
            }
        });
        $('.courses_performance').owlCarousel({
            items: 10,
            loop: false,
            margin: 30,
            nav: true,
            dots: false,
            navText: ["<i class='uil uil-angle-left'></i>", "<i class='uil uil-angle-right'></i>"],
            responsive: {
                0: {
                    items: 1
                },
                600: {
                    items: 1
                },
                1000: {
                    items: 1
                },
                1200: {
                    items: 1
                },
                1400: {
                    items: 1
                }
            }
        });

        $('.edututs_news').owlCarousel({
            items: 10,
            loop: false,
            margin: 30,
            nav: true,
            dots: false,
            navText: ["<i class='uil uil-angle-left'></i>", "<i class='uil uil-angle-right'></i>"],
            responsive: {
                0: {
                    items: 1
                },
                600: {
                    items: 1
                },
                1000: {
                    items: 1
                },
                1200: {
                    items: 1
                },
                1400: {
                    items: 1
                }
            }
        });
    </script>
@endsection
