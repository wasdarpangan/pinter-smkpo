@extends('layouts.app')

@section('title', 'Daftar Kuis')

@section('content')
@php($backUrl = !empty($course->course_id) ? url('master/course/'.$course->course_id.'/sub/index') : url('master/course/index'))
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            @if (!empty($course->course_id))
                <li><a href="{{ $backUrl }}">Sub Pembelajaran</a></li>
            @endif
            <li>{{ $course->title }}</li>
            <li aria-current="page">Kuis</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Kuis</h2>
        <p class="thm-page-header__subtitle">Pre test, kuis, dan post test pada {{ $course->title }}.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ $backUrl }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
        <a href="{{ url('master/course/'.$course->id.'/quiz/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Kuis</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul kuis" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="category">Kategori</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Kategori" name="category" id="category" value="{{ $param['category'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="status">Status</label>
            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'custom-select', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-clipboard-notes thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada kuis</p>
                <p class="thm-empty__text">Tidak ada kuis yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kuis</th>
                        <th class="text-center">Durasi</th>
                        <th class="text-center">Skor minimal</th>
                        <th class="text-center">Total soal</th>
                        <th>Status</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td data-label="Kuis">
                                <span class="thm-cell-main__text">
                                    <span class="thm-cell-main__title">{{ $item->title }}</span>
                                    <span class="thm-cell-main__sub">{{ $item->category }}</span>
                                </span>
                            </td>
                            <td class="text-center text-nowrap" data-label="Durasi">{{ getHourMinuteSecond($item->duration) }}</td>
                            <td class="text-center" data-label="Skor minimal">{{ $item->score_min }}</td>
                            <td class="text-center" data-label="Total soal">{{ $item->total_soal }}</td>
                            <td data-label="Status">
                                @if ($item->deleted_at)
                                    <span class="thm-badge thm-badge--neutral">Tidak Aktif</span>
                                @else
                                    <span class="thm-badge thm-badge--success">Aktif</span>
                                @endif
                            </td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/quiz/edit?id='.$item->id) }}">Ubah</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/'.$course->id.'/quiz/detail?id='.$item->id) }}')">Detail</a>
                                        @if ($item->deleted_at)
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="swalActive('{{ getEncryptId($item->id) }}')">Aktifkan</a>
                                        @else
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="swalInactive('{{ getEncryptId($item->id) }}')">Non Aktifkan</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'kuis', 'limits' => $list['limit'], 'limit' => $param['limit']])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function updateFilter() {
            var title = $('#title').val();
            var category = $('#category').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&category='+encodeURIComponent(category)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
        }

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function swalActive(id) {
            swalWithBootstrapButtons.fire({
                title: "Apakah Anda yakin?",
                text: "Anda tidak akan dapat membatalkan ini!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, aktifkan!",
                cancelButtonText: "Tidak, batalkan!",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/'.$course->id.'/quiz/active') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Diaktifkan!",
                                text: "Data anda telah diaktifkan.",
                                icon: "success",
                            }).then(function (result) {
                                if (result.value) {
                                    location.reload();
                                }
                            });
                        }, 
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, '+exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Dibatalkan",
                        text: "Data anda aman :)",
                        icon: "error",
                    });
                }
            });
        }

        function swalInactive(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Anda tidak akan dapat membatalkan ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, nonaktifkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/'.$course->id.'/quiz/inactive') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Dinonaktifkan!",
                                text: "Data anda telah dinonaktifkan.",
                                icon: "success",
                            }).then(function (result) {
                                if (result.value) {
                                    location.reload();
                                }
                            });
                        }, 
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, '+exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Dibatalkan",
                        text: "Data anda aman :)",
                        icon: "error",
                    });
                }
            });
        }
    </script>
@endsection
