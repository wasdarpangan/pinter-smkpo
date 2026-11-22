@extends('layouts.app')

@section('title', 'Daftar Materi')

@section('content')
@php
    $backUrl = !empty($course->course_id) ? url('master/course/'.$course->course_id.'/sub/index') : url('master/course/index');
@endphp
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
            <li aria-current="page">Materi</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Materi</h2>
        <p class="thm-page-header__subtitle">Materi pembelajaran pada {{ $course->title }}.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ $backUrl }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
        <a href="{{ url('master/course/'.$course->id.'/content/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Materi</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul materi" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="description">Deskripsi</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Cari deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-book-open thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada materi</p>
                <p class="thm-empty__text">Materi akan tampil di sini setelah ditambahkan.</p>
                <a href="{{ url('master/course/'.$course->id.'/content/create') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Materi</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Materi</th>
                        <th>Tipe</th>
                        <th class="text-center">File</th>
                        <th class="text-right">Ukuran</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        @php
                            if (count($item->courseUserContents) > 0) {
                                $open = 'Akan menghapus materi ini?<br><br>Materi pada transaksi masing-masing peserta akan ikut terhapus juga!';
                            } else {
                                $open = 'You won`t be able to revert this!';
                            }
                        @endphp
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td class="thm-cell-wrap" data-label="Materi">
                                <span class="thm-cell-main__title">{{ $item->title }}</span>
                                <span class="thm-cell-main__sub">{!! nl2br(e($item->description)) !!}</span>
                            </td>
                            <td data-label="Tipe">
                                <span class="thm-badge thm-badge--info">{{ $item->type }}</span>
                                @if ($item->duration_iframe)
                                    <small class="d-block text-muted mt-1">{{ ($item->duration_iframe / 60) }} Menit</small>
                                @endif
                            </td>
                            <td class="text-center" data-label="File">
                                @if ($item->file)
                                    <a href="{{ url('master/course/'.$course->id.'/content/file?id='.$item->id) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener" aria-label="Unduh file materi {{ $item->title }}"><i class="uil uil-file-download" aria-hidden="true"></i>{{ $item->file_type ? ' .'.$item->file_type : '' }}</a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap" data-label="Ukuran">
                                @if ($item->file_size)
                                    {{ number_format(getSizeMb($item->file_size), 2) }} MB
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/content/edit?id='.$item->id) }}">Ubah</a>
                                        {{-- <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/'.$course->id.'/content/detail?id='.$item->id) }}')">Detail</a> --}}
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item thm-danger" href="javascript:void(0);" onclick="swalDelete('{{ $open }}','{{ getEncryptId($item->id) }}')">Hapus</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'materi', 'limits' => $list['limit'], 'limit' => $param['limit']])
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
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&description='+encodeURIComponent(description)+'&limit='+encodeURIComponent(limit);
        }

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function swalDelete(open, id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah anda yakin?',
                html: open,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/'.$course->id.'/content/delete') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Dihapus!",
                                text: "Data Anda telah dihapus.",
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
