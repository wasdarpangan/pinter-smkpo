@extends('layouts.app')

@section('title', 'Daftar Pembelajaran')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li aria-current="page">Pembelajaran</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Pembelajaran</h2>
        <p class="thm-page-header__subtitle">Kelola pelatihan beserta materi, bank soal, kuis, survey, dan sertifikatnya.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('master/course/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Pembelajaran</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul Pembelajaran</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="description">Deskripsi</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="category">Kategori</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Kategori" name="category" id="category" value="{{ $param['category'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-book-open thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada pembelajaran</p>
                <p class="thm-empty__text">Tidak ada pembelajaran yang sesuai dengan filter.</p>
                <a href="{{ url('master/course/create') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Pembelajaran</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">Urutan</th>
                        <th>Pembelajaran</th>
                        <th>Deskripsi</th>
                        <th>Kategori</th>
                        <th>Publish</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center" data-label="Urutan">{{ $item->order }}</td>
                            <td data-label="Pembelajaran">
                                <div class="thm-cell-main">
                                    <img src="{{ url('storage/'.$item->image) }}" alt="" width="64" height="40" class="rounded" style="object-fit: cover; flex: 0 0 64px;">
                                    <span class="thm-cell-main__text">
                                        <span class="thm-cell-main__title">{{ $item->title }}</span>
                                        <span class="thm-badge thm-badge--info mt-1">{{ getTypeLabelCourse($item->type) }}</span>
                                        @if (!empty($item->certificate_incomplete))
                                            <a href="{{ url('master/course/certificate?id='.$item->id) }}" class="thm-badge thm-badge--warning mt-1" title="Background dan/atau spesimen TTD sertifikat belum di-upload atau filenya tidak ditemukan">Sertifikat belum lengkap</a>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td class="thm-cell-wrap" data-label="Deskripsi"><span class="text-muted small">{!! nl2br(e($item->description)) !!}</span></td>
                            <td data-label="Kategori">{{ $item->category }}</td>
                            <td data-label="Publish"><span class="thm-badge thm-badge--{{ $item->published_at ? 'success' : 'neutral' }}">{{ $item->published_at ? 'Ya' : 'Tidak' }}</span></td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if (!$item->published_at)
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="swalPublish('{{ getEncryptId($item->id) }}')">Publish</a>
                                        @else
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="swalUnpublish('{{ getEncryptId($item->id) }}')">Batal Publish</a>
                                        @endif
                                        <div class="dropdown-divider"></div>
                                        @if ($item->type == 'Many')
                                            <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/sub/index') }}">Sub Pembelajaran</a>
                                        @else
                                            <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/content/index') }}">Materi</a>
                                        @endif
                                        <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/question/index') }}">Bank Soal</a>
                                        <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/quiz/index') }}">Kuis</a>
                                        <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/survey/index') }}">Survey</a>
                                        <a class="dropdown-item" href="{{ url('master/course/certificate?id='.$item->id) }}">Sertifikat</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/detail?id='.$item->id) }}')">Detail</a>
                                        <a class="dropdown-item" href="{{ url('master/course/edit?id='.$item->id) }}">Ubah</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item thm-danger" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($item->id) }}')">Hapus</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'pembelajaran', 'limits' => $list['limit'], 'limit' => $param['limit']])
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
            var description = $('#description').val();
            var category = $('#category').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&description='+encodeURIComponent(description)+'&category='+encodeURIComponent(category)+'&limit='+encodeURIComponent(limit);
        }

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function swalPublish(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Akan menerbitkan pelatihan tersebut di menu Course peserta!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, terbitkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/publish') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            if (data.status == 'OK') {
                                swalWithBootstrapButtons.fire({
                                    title: "Sukses!",
                                    text: "Pelatihan tersebut berhasil diterbitkan di menu Course peserta.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) {
                                        location.reload();
                                    }
                                });
                            } else {
                                swalWithBootstrapButtons.fire({
                                    title: "Gagal!",
                                    html: data.message,
                                    icon: "error",
                                }).then(function (result) {
                                    if (result.value) {
                                        location.reload();
                                    }
                                });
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
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Dibatalkan",
                        text: "Data anda aman :)",
                        icon: "error",
                    });
                }
            });
        }

        function swalUnpublish(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Akan membatalkan penerbitan pelatihan tersebut di menu Course peserta!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, lanjutkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/unpublish') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            if (data && data.status == 'FAILED') {
                                swalWithBootstrapButtons.fire({
                                    title: "Gagal!",
                                    text: data.message,
                                    icon: "error",
                                });
                                return;
                            }
                            swalWithBootstrapButtons.fire({
                                title: "Sukses!",
                                text: "Pelatihan tersebut berhasil dibatalkan penerbitannya di menu Course peserta.",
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

        function swalDelete(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Anda tidak akan dapat membatalkan operasi ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/delete') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Dihapus!",
                                text: "Data anda telah dihapus.",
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
