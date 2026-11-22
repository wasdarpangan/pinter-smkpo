@extends('layouts.app')

@section('title', 'Kalender Kegiatan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Master</li>
            <li aria-current="page">Kalender Kegiatan</li>
        </ol>
        <h2 class="thm-page-header__title">Kalender Kegiatan</h2>
        <p class="thm-page-header__subtitle">Kegiatan yang tampil di halaman Kalender Acara peserta.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('master/event/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Kegiatan</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul Kegiatan</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul kegiatan" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="date">Bulan Kegiatan</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Pilih bulan" name="date" id="date" value="{{ $param['date'] }}" onchange="updateFilter()">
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
                <i class="uil uil-calendar-alt thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada kegiatan</p>
                <p class="thm-empty__text">Tidak ada kegiatan yang sesuai dengan filter.</p>
                <a href="{{ url('master/event/create') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Kegiatan</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kegiatan</th>
                        <th>Tanggal Kegiatan</th>
                        <th>Deskripsi</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td data-label="Kegiatan">
                                <span class="thm-cell-main__text">
                                    <span class="thm-cell-main__title">{{ $item->title }}</span>
                                    @if ($item->category)<span class="thm-cell-main__sub">{{ $item->category }}</span>@endif
                                </span>
                            </td>
                            <td class="text-nowrap" data-label="Tanggal">{{ IndonesianDate($item->start_date, false) }} s.d {{ IndonesianDate($item->end_date, false) }}</td>
                            <td class="thm-cell-wrap" data-label="Deskripsi"><span>{!! nl2br(e($item->description)) !!}</span></td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/event/detail?id='.$item->id) }}')">Detail</a>
                                        <a class="dropdown-item" href="{{ url('master/event/edit?id='.$item->id) }}">Ubah</a>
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
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'kegiatan', 'limits' => $list['limit'], 'limit' => $param['limit']])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
    <link href="{{ asset('asse/vendor/bootstrap-datepicker/css/bootstrap-datepicker.min.css') }}" rel="stylesheet">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script src="{{ asset('asse/vendor/bootstrap-datepicker/js/bootstrap-datepicker.min.js') }}"></script>
    <script type="text/javascript">
        $(function() {
            $("#date").datepicker( {
                format: "yyyy-mm",
                viewMode: "months", 
                minViewMode: "months"
            });
        });

        function updateFilter() {
            var title = $('#title').val();
            var date = $('#date').val();
            var description = $('#description').val();
            var category = $('#category').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&date='+encodeURIComponent(date)+'&description='+encodeURIComponent(description)+'&category='+encodeURIComponent(category)+'&limit='+encodeURIComponent(limit);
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
                title: 'Apakah anda yakin?',
                text: "Anda tidak akan dapat mengembalikan ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/event/delete') }}',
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
