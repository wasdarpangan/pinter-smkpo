@extends('layouts.app')

@section('title', 'Daftar Sub Pembelajaran')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li>{{ $course->title }}</li>
            <li aria-current="page">Sub Pembelajaran</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Sub Pembelajaran</h2>
        <p class="thm-page-header__subtitle">Sub pembelajaran pada pelatihan {{ $course->title }}.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('master/course/index') }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
        <a href="{{ url('master/course/'.$course->id.'/sub/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Sub Pembelajaran</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul sub pembelajaran" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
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
                <i class="uil uil-layer-group thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada sub pembelajaran</p>
                <p class="thm-empty__text">Sub pembelajaran akan tampil di sini setelah ditambahkan.</p>
                <a href="{{ url('master/course/'.$course->id.'/sub/create') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Sub Pembelajaran</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">Urutan</th>
                        <th>Sub pembelajaran</th>
                        <th class="text-center">JP</th>
                        <th class="text-center">Kuis</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center" data-label="Urutan">{{ $item->order }}</td>
                            <td class="thm-cell-wrap" data-label="Sub pembelajaran">
                                <div class="thm-cell-main">
                                    @if ($item->image)
                                        <img src="{{ url('storage/'.$item->image) }}" alt="" width="64" height="40" class="rounded" style="object-fit: cover; flex: 0 0 64px;">
                                    @endif
                                    <span class="thm-cell-main__text">
                                        <span class="thm-cell-main__title">{{ $item->title }}</span>
                                        <span class="thm-cell-main__sub">{!! nl2br(e($item->description)) !!}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="text-center" data-label="JP">{{ $item->lesson_hours }}</td>
                            <td class="text-center" data-label="Kuis"><span class="thm-badge thm-badge--{{ $item->has_quiz ? 'info' : 'neutral' }}">{{ $item->has_quiz ? 'Ya' : 'Tidak' }}</span></td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if ($item->has_quiz)
                                            <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/quiz/index') }}">Kuis</a>
                                            <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/question/index') }}">Bank Soal</a>
                                        @endif
                                        <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/content/index') }}">Materi</a>
                                        <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/sub/edit?id='.$item->id) }}">Ubah</a>
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/'.$course->id.'/sub/detail?id='.$item->id) }}')">Detail</a>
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
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'sub pembelajaran', 'limits' => $list['limit'], 'limit' => $param['limit']])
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

        function swalDelete(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apa Anda Yakin?',
                text: "Anda tidak akan dapat mengembalikan ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/'.$course->id.'/sub/delete') }}',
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
                        text: "Data Anda aman :)",
                        icon: "error",
                    });
                }
            });
        }
    </script>
@endsection
