@extends('layouts.app')

@section('title', 'Pelatihan')

@section('content')
@php($rating = rateCourse($course->id, true))
@php($participants = countCourseUser($course->id))
@php($tab = request('tab') == 'reviews' ? 'reviews' : 'courses')
<div class="dsb mc">
    <ol class="thm-breadcrumb">
        <li><a href="{{ url('course/list') }}">Pelatihan</a></li>
        <li aria-current="page">Detail</li>
    </ol>

    <div class="row">@include('layouts.notification')</div>

    <section class="dsb-card mc-hero">
        <div class="mc-hero__media dsb-course__media">
            @if ($course->image)
                <img src="{{ url('storage/'.$course->image) }}" alt="">
            @endif
            @if ($course->category)
                <span class="dsb-chip">{{ $course->category->label }}</span>
            @endif
            @if (getDiffInDays($course->created_at) <= 3)
                <span class="dsb-chip dsb-chip--new">Baru</span>
            @endif
        </div>
        <div class="mc-hero__body">
            <h2 class="mc-hero__title">{{ $course->title }}</h2>
            @if ($cu)
                <span class="thm-badge {{ $cu->status === 'Selesai' ? 'thm-badge--success' : 'thm-badge--info' }}">{{ $cu->status === 'Selesai' ? 'Selesai' : 'Terdaftar' }}</span>
            @endif
            <ul class="mc-meta mc-hero__meta">
                <li><i class="uil uil-users-alt" aria-hidden="true"></i> {{ $participants }} peserta</li>
                <li><i class="uil uil-star" aria-hidden="true"></i> {{ $rating !== '' ? str_replace('.', ',', number_format((float) $rating, 1)) : 'Belum ada rating' }} ({{ userRateCourse($course->id) }} timbal balik)</li>
                <li><i class="uil uil-file-alt" aria-hidden="true"></i> {{ $data['total_content'] }} materi &middot; Pre Test &amp; Post Test</li>
                <li><i class="uil uil-clock-eight" aria-hidden="true"></i> Diterbitkan {{ shortRelativeTime($course->created_at) }}</li>
            </ul>
            <p class="mc-hero__desc">{!! nl2br(e($course->description)) !!}</p>
            <div class="mc-hero__actions">
                @if ($cu && $cu->status === 'Selesai' && $cu->certificate_number)
                    <a href="{{ url('mycourse/certificate?id='.$cu->id) }}" class="dsb-btn mc-btn--success" target="_blank" rel="noopener"><i class="uil uil-award" aria-hidden="true"></i> Unduh sertifikat</a>
                    @if ($recert['can_retake'])
                        <span class="thm-badge thm-badge--warning">{{ \App\Services\Learning\Recertification::LABEL_DUE }}</span>
                        <form method="POST" action="{{ url('course/retake') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ getEncryptId($course->id) }}">
                            <button type="submit" class="dsb-btn mc-btn--warning border-0"><i class="uil uil-redo" aria-hidden="true"></i> Ambil Ulang</button>
                        </form>
                    @endif
                @elseif ($cu)
                    <a href="{{ url('course/add?id='.getEncryptId($course->id)) }}" class="dsb-btn mc-btn--primary"><i class="uil uil-play" aria-hidden="true"></i> {{ $cu->status === 'Selesai' ? 'Lihat hasil' : 'Lanjutkan pelatihan' }}</a>
                @else
                    <a href="{{ url('course/add?id='.getEncryptId($course->id)) }}" class="dsb-btn mc-btn--primary"><i class="uil uil-arrow-right" aria-hidden="true"></i> Mulai pelatihan</a>
                @endif
                <button type="button" class="mc-react" onclick="like('like','{{$course->id}}')" aria-label="Suka ({{ count($course->courseLike) }})">
                    <i class="uil uil-thumbs-up" aria-hidden="true"></i> {{ count($course->courseLike) }}
                </button>
                <button type="button" class="mc-react" onclick="like('unlike','{{$course->id}}')" aria-label="Tidak suka ({{ count($course->courseUnLike) }})">
                    <i class="uil uil-thumbs-down" aria-hidden="true"></i> {{ count($course->courseUnLike) }}
                </button>
            </div>
        </div>
    </section>

    <nav class="mc-detail-tabs" aria-label="Bagian pelatihan">
        <div class="nav mc-tabs" id="nav-tab" role="tablist">
            <a class="nav-item nav-link" id="nav-about-tab" data-toggle="tab" href="#nav-about" role="tab" aria-selected="false">Tentang</a>
            <a class="nav-item nav-link {{ $tab == 'courses' ? 'active' : '' }}" id="nav-courses-tab" data-toggle="tab" href="#nav-courses" role="tab" aria-selected="{{ $tab == 'courses' ? 'true' : 'false' }}">Isi Pelatihan</a>
            <a class="nav-item nav-link {{ $tab == 'reviews' ? 'active' : '' }}" id="nav-reviews-tab" data-toggle="tab" href="#nav-reviews" role="tab" aria-selected="{{ $tab == 'reviews' ? 'true' : 'false' }}">Ulasan</a>
            <a class="nav-item nav-link" id="nav-comment-tab" data-toggle="tab" href="#nav-comment" role="tab" aria-selected="false">Komentar</a>
        </div>
    </nav>

    <div class="tab-content" id="nav-tabContent">
        <div class="tab-pane fade" id="nav-about" role="tabpanel" aria-labelledby="nav-about-tab">
            <div class="dsb-card">
                <h3 class="dsb-section__title mb-2">Deskripsi</h3>
                <p class="mb-0">{!! nl2br(e($course->description)) !!}</p>
            </div>
        </div>

        <div class="tab-pane fade {{ $tab == 'courses' ? 'show active' : '' }}" id="nav-courses" role="tabpanel" aria-labelledby="nav-courses-tab">
            <div class="dsb-card">
                <div class="dsb-section__head">
                    <h3 class="dsb-section__title">Isi Pelatihan</h3>
                    <span class="dsb-course__meta">{{ $data['total_content'] }} materi</span>
                </div>
                <ol class="mc-syllabus">
                    <li class="mc-syllabus__step">
                        <i class="uil uil-file-check-alt" aria-hidden="true"></i>
                        <span class="mc-syllabus__name">Pre Test</span>
                        @if ($cu && !is_null($cu->score_pre))
                            <span class="thm-badge thm-badge--success">Selesai</span>
                        @endif
                    </li>
                    @foreach ($data['lectures'] as $item)
                        <li class="mc-syllabus__group">
                            <div class="mc-syllabus__step">
                                <i class="uil uil-presentation-play" aria-hidden="true"></i>
                                <span class="mc-syllabus__name">{{ $item['title'] }}</span>
                                <span class="mc-syllabus__count">{{ count($item['contents']) }} materi</span>
                                @if ($cu && $course->type == 'Many' && (($item['has_quiz'] && in_array($item['id'], $quiz_finishes)) || !$item['has_quiz']) )
                                    <span class="thm-badge thm-badge--info">Dibuka</span>
                                @endif
                            </div>
                            <ul class="mc-syllabus__items">
                                @foreach ($item['contents'] as $element)
                                    <li>
                                        <i class="uil {{ getIconFileType($element['type']) }}" aria-hidden="true"></i>
                                        <span class="mc-syllabus__name">{{ $element['title'] }}</span>
                                        @if ($element['duration_iframe'])
                                            <span class="mc-syllabus__count">{{ gmdate('H:i', $element['duration_iframe']) }}</span>
                                        @endif
                                        @if (in_array($element['id'], $content_views))
                                            <i class="uil uil-check-circle mc-syllabus__done" title="Sudah dibuka"></i><span class="sr-only">Sudah dibuka</span>
                                        @endif
                                    </li>
                                @endforeach
                                @if ($course->type == 'Many' && $item['has_quiz'])
                                    <li>
                                        <i class="uil uil-file-alt" aria-hidden="true"></i>
                                        <span class="mc-syllabus__name">Kuis</span>
                                        @if (in_array($item['id'], $quiz_finishes))
                                            <i class="uil uil-check-circle mc-syllabus__done" title="Selesai"></i><span class="sr-only">Selesai</span>
                                        @endif
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endforeach
                    <li class="mc-syllabus__step">
                        <i class="uil uil-file-check-alt" aria-hidden="true"></i>
                        <span class="mc-syllabus__name">Post Test</span>
                        @if ($cu && !is_null($cu->score_post) && ($cu->exam_result_post == 'Lulus' || $cu->status == 'Selesai'))
                            <span class="thm-badge thm-badge--success">Selesai</span>
                        @endif
                    </li>
                </ol>
            </div>
        </div>

        <div class="tab-pane fade {{ $tab == 'reviews' ? 'show active' : '' }}" id="nav-reviews" role="tabpanel" aria-labelledby="nav-reviews-tab">
            <div class="mc-reviews">
                <div class="dsb-card reviews_left">
                    <h3 class="dsb-section__title">Timbal Balik Peserta</h3>
                    <div class="mc-reviews__score">
                        <span class="mc-reviews__value">{{ $rating !== '' ? str_replace('.', ',', number_format((float) $rating, 1)) : '-' }}</span>
                        <div class="rating-box">{{ valueRate($rating) }}</div>
                        <span class="dsb-course__meta">Rating pelatihan &middot; {{ userRateCourse($course->id) }} timbal balik</span>
                    </div>
                    <p class="dsb-course__meta mb-2">Pilih baris untuk menyaring ulasan.</p>
                    @foreach ([5, 4, 3, 2, 1] as $star)
                        @php($pct = rateCourseProgres($course->id, $star))
                        <div class="mc-reviews__row rating-filter" data-rating="{{ $star }}" role="button" tabindex="0" aria-label="Tampilkan ulasan bintang {{ $star }}">
                            <span class="mc-reviews__star">{{ $star }} <i class="uil uil-star" aria-hidden="true"></i></span>
                            <div class="dsb-progress"><div class="dsb-progress__bar" style="width: {{ $pct }}%" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div></div>
                            <span class="mc-reviews__pct">{{ round($pct) }}%</span>
                        </div>
                    @endforeach
                    <button id="reset-rating-filter-left" type="button" class="btn btn-sm btn-outline-secondary d-none mt-2">Hapus filter rating</button>
                </div>
                <div class="dsb-card">
                    <h3 class="dsb-section__title mb-2">Ulasan</h3>
                    <div class="review_all120">
                        @foreach ($course->courseUser as $item)
                            <div class="review_item mc-review" data-rating="{{ floor($item->rating) }}">
                                <img src="{{getProfilePhotoPath($item->user)}}" alt="" class="mc-avatar">
                                <div class="mc-review__body">
                                    <div class="mc-review__head">
                                        <strong>{{$item->feedback_secret == true ? nameSecret($item->user->name) : $item->user->name}}</strong>
                                        <span class="dsb-course__meta">{{ shortRelativeTime($item->feedback_at) }}</span>
                                    </div>
                                    <div class="rating-box">{{ valueRate(floor($item->rating)) }}</div>
                                    <p class="mc-review__text">{{$item->feedback}}</p>
                                </div>
                            </div>
                        @endforeach
                        @if (count($course->courseUser) === 0)
                            <div class="thm-empty">
                                <i class="uil uil-comment-alt-message thm-empty__icon" aria-hidden="true"></i>
                                <p class="thm-empty__title">Belum ada ulasan</p>
                                <p class="thm-empty__text">Ulasan tampil setelah peserta menyelesaikan pelatihan dan mengisi feedback.</p>
                            </div>
                        @endif
                        <div id="no-reviews-alert" class="alert alert-info d-none">Belum ada ulasan untuk rating ini.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="nav-comment" role="tabpanel" aria-labelledby="nav-comment-tab">
            <div class="dsb-card mb-3">
                {{ html()->form('POST', url('course/comment'))->attributes(['id' => 'my-form'])->open() }}
                {{ html()->hidden('id', $course->id) }}
                <label class="thm-field__label" for="comment">Tulis komentar</label>
                <textarea required class="form-control" name="comment" id="comment" rows="3" placeholder="Apa pendapat anda?"></textarea>
                <div class="text-right mt-2">
                    <button class="btn btn-primary" type="submit"><i class="uil uil-message" aria-hidden="true"></i> Bagikan</button>
                </div>
                {{ html()->closeModelForm() }}
            </div>
            <div class="dsb-card">
                @forelse ($comment as $item)
                    <div class="mc-review">
                        <img class="mc-avatar" alt="" src="{{getProfilePhotoPath($item->user)}}">
                        <div class="mc-review__body">
                            <div class="mc-review__head">
                                <strong>{{$item->user->name}}</strong>
                                <span class="dsb-course__meta">{{ shortRelativeTime($item->created_at) }}</span>
                            </div>
                            <p class="mc-review__text">{!! nl2br(e($item->comment)) !!}</p>
                        </div>
                    </div>
                @empty
                    <div class="thm-empty">
                        <i class="uil uil-comments thm-empty__icon" aria-hidden="true"></i>
                        <p class="thm-empty__title">Belum ada komentar</p>
                        <p class="thm-empty__text">Jadilah yang pertama membagikan pendapat tentang pelatihan ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/star-rating.css') }}" rel="stylesheet">
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="{{ asset('js/star-rating.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        $( document ).ready(function(){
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
            function showResetButtons(show) {
                const $btnRight = $('#reset-rating-filter');
                const $btnLeft = $('#reset-rating-filter-left');
                if ($btnRight.length) { show ? $btnRight.removeClass('d-none') : $btnRight.addClass('d-none'); }
                if ($btnLeft.length) { show ? $btnLeft.removeClass('d-none') : $btnLeft.addClass('d-none'); }
            }
            function applyFilterFromValue(val) {
                filterReviews(val);
                setActiveRatingRow(val);
                showResetButtons(!!val);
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

                // Bind reset buttons (right and left)
                $('#reset-rating-filter, #reset-rating-filter-left').on('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    applyFilterFromValue('');
                });
            }
            bindFilterControl();

            // Rating rows are buttons for the keyboard too.
            $('.reviews_left .rating-filter').on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    $(this).trigger('click');
                }
            });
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
