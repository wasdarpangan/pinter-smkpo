@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
@include('partials.verify_email_banner')
<div class="dsb mc">
    <section class="dsb-card mc-profile">
        <img src="{{ getProfilePhotoPath() }}" alt="" class="mc-profile__avatar">
        <div class="mc-profile__id">
            <h2 class="mc-profile__name">{{ session('name') }} <i class="uil uil-check-circle" aria-hidden="true" title="Akun terverifikasi"></i></h2>
            <p class="mc-profile__position">{{ session('position') }}</p>
            <ul class="mc-meta">
                <li><i class="uil uil-building" aria-hidden="true"></i> {{ $user->company_name ?: '-' }}</li>
                <li><i class="uil uil-tag-alt" aria-hidden="true"></i> {{ $user->type ?: '-' }}</li>
            </ul>
        </div>
        <div class="mc-profile__actions">
            <a href="{{ url('profile/edit') }}" class="btn btn-primary"><i class="uil uil-edit" aria-hidden="true"></i> Ubah Profil</a>
            <a href="{{ url('profile/password') }}" class="btn btn-secondary"><i class="uil uil-lock" aria-hidden="true"></i> Perbarui Kata Sandi</a>
        </div>
        <dl class="mc-profile__stats">
            <div><dt>Pelatihan Saya</dt><dd>{{ $data['total_mycourse'] }}</dd></div>
            <div><dt>Sertifikat Saya</dt><dd>{{ count($certificates) }}</dd></div>
            <div><dt>Ulasan Pelatihan</dt><dd>{{ $data['total_review'] }}</dd></div>
            <div><dt>Komentar Pelatihan</dt><dd>{{ $data['total_comment'] }}</dd></div>
        </dl>
    </section>

    <div class="row">@include('layouts.notification')</div>

    <nav aria-label="Bagian profil">
        <div class="nav mc-tabs" id="nav-tab" role="tablist">
            <a class="nav-item nav-link active" id="nav-about-tab" data-toggle="tab" href="#nav-about" role="tab" aria-selected="true">Tentang</a>
            <a class="nav-item nav-link" id="nav-courses-tab" data-toggle="tab" href="#nav-courses" role="tab" aria-selected="false">Pelatihan Saya</a>
            <a class="nav-item nav-link" id="nav-certificate-tab" data-toggle="tab" href="#nav-certificate" role="tab" aria-selected="false">Sertifikat Saya</a>
            <a class="nav-item nav-link" id="nav-reviews-tab" data-toggle="tab" href="#nav-reviews" role="tab" aria-selected="false">Ulasan Pelatihan</a>
            <a class="nav-item nav-link" id="nav-comment-tab" data-toggle="tab" href="#nav-comment" role="tab" aria-selected="false">Komentar Pelatihan</a>
        </div>
    </nav>

    <div class="tab-content" id="nav-tabContent">
        <div class="tab-pane fade show active" id="nav-about" role="tabpanel" aria-labelledby="nav-about-tab">
            <div class="dsb-card">
                <h3 class="dsb-section__title mb-2">Tentang Saya</h3>
                <dl class="thm-kv">
                    <dt>Jenis Pendaftaran</dt><dd>{{ $user->type }}</dd>
                    <dt>Nama Pengguna</dt><dd>{{ $user->name }}</dd>
                    <dt>NIK</dt><dd>{{ $user->nik }}</dd>
                    <dt>No. Whatsapp</dt><dd>{{ $user->phone_number }}</dd>
                    <dt>Alamat</dt><dd>{{ $user->address }}</dd>
                    <dt>Perusahaan</dt><dd>{{ $user->company_name }}</dd>
                    <dt>Jabatan</dt><dd>{{ $user->position }}</dd>
                    <dt>Login Terakhir</dt><dd>{{ $user->last_login_at }}</dd>
                </dl>
            </div>
        </div>
        <div class="tab-pane fade" id="nav-courses" role="tabpanel" aria-labelledby="nav-courses-tab">
            <h3 class="dsb-section__title mb-3">Pelatihan Saya ({{ $data['total_mycourse'] }})</h3>
            @if (count($data['total_mycourse_detail']) === 0)
                <div class="dsb-card">
                    <div class="thm-empty">
                        <i class="uil uil-book-open thm-empty__icon" aria-hidden="true"></i>
                        <p class="thm-empty__title">Anda belum mengikuti pelatihan</p>
                        <p class="thm-empty__text">Pilih pelatihan dari katalog untuk mulai belajar.</p>
                        <div class="thm-empty__action"><a href="{{ url('course/list') }}" class="btn btn-primary">Jelajahi pelatihan</a></div>
                    </div>
                </div>
            @else
                <div class="dsb-grid mc-grid-4">
                    @foreach ($data['total_mycourse_detail'] as $item)
                        @php($courseRating = rateCourse($item->c_id, true))
                        <article class="mc-card">
                            <div class="dsb-course__media">
                                @if ($item->image)
                                    <img src="{{ url('storage/'.$item->image) }}" alt="" loading="lazy">
                                @endif
                                @if ($item->category)
                                    <span class="dsb-chip">{{ $item->category }}</span>
                                @endif
                                @if (getDiffInDays($item->created_at) <= 3)
                                    <span class="dsb-chip dsb-chip--new">Baru</span>
                                @endif
                            </div>
                            <div class="dsb-course__body">
                                @if (is_null($item->published_at))
                                    <span class="thm-badge thm-badge--neutral mc-unpub" title="Pelatihan ini tidak lagi tampil di katalog, tetapi tetap dapat Anda lanjutkan.">Tidak lagi diterbitkan</span>
                                @endif
                                <h3 class="dsb-course__title">{{ $item->title }}</h3>
                                <ul class="mc-meta">
                                    <li><i class="uil uil-users-alt" aria-hidden="true"></i> {{ countCourseUser($item->c_id) }} Pengguna</li>
                                    @if ($courseRating !== '')
                                        <li><i class="uil uil-star" aria-hidden="true"></i> <span class="sr-only">Rating</span> {{ $courseRating }}</li>
                                    @endif
                                </ul>
                                <p class="dsb-course__meta">Diikuti {{ shortRelativeTime($item->created_at) }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="tab-pane fade" id="nav-certificate" role="tabpanel" aria-labelledby="nav-certificate-tab">
            <div class="dsb-card p-0 thm-table-card">
                @include('modules.mycertificate._table', ['certificates' => $certificates])
            </div>
        </div>
        <div class="tab-pane fade" id="nav-reviews" role="tabpanel" aria-labelledby="nav-reviews-tab">
            <div class="dsb-card">
                <div class="thm-empty">
                    <i class="uil uil-star thm-empty__icon" aria-hidden="true"></i>
                    @if ($data['total_review'] > 0)
                        <p class="thm-empty__title">{{ $data['total_review'] }} ulasan pelatihan</p>
                        <p class="thm-empty__text">Ulasan Anda tampil di tab Ulasan pada halaman detail setiap pelatihan.</p>
                    @else
                        <p class="thm-empty__title">Belum ada ulasan</p>
                        <p class="thm-empty__text">Ulasan diisi lewat form Feedback setelah Anda lulus Post Test.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="nav-comment" role="tabpanel" aria-labelledby="nav-comment-tab">
            <div class="dsb-card">
                <div class="thm-empty">
                    <i class="uil uil-comments thm-empty__icon" aria-hidden="true"></i>
                    @if ($data['total_comment'] > 0)
                        <p class="thm-empty__title">{{ $data['total_comment'] }} komentar pelatihan</p>
                        <p class="thm-empty__text">Komentar Anda tampil di tab Komentar pada halaman detail setiap pelatihan.</p>
                    @else
                        <p class="thm-empty__title">Belum ada komentar</p>
                        <p class="thm-empty__text">Komentar dapat dibagikan di tab Komentar pada halaman detail pelatihan.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    <link href="{{ asset('css/mycourse.css') }}" rel="stylesheet">
@endsection
