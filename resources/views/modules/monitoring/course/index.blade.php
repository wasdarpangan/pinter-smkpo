@extends('layouts.app')

@section('title', 'Pemantauan Pelatihan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Pemantauan</li>
            <li aria-current="page">Pelatihan</li>
        </ol>
        <h2 class="thm-page-header__title">Pemantauan Pelatihan</h2>
        <p class="thm-page-header__subtitle">Progres peserta di setiap pelatihan.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('monitoring/course/certificate_export') }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="uil uil-file-export" aria-hidden="true"></i> Export Sertifikat</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul Pelatihan</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul pelatihan" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="name">Nama Peserta</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari nama peserta" name="name" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="certificate_number">Nomor Sertifikat</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari nomor sertifikat" name="certificate_number" id="certificate_number" value="{{ $param['certificate_number'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="status">Status</label>
            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'custom-select', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-database-alt thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Tidak ada data pemantauan</p>
                <p class="thm-empty__text">Tidak ada pendaftaran pelatihan yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Judul Pelatihan</th>
                        <th>Nama Peserta</th>
                        <th>Status</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        @php($tone = $item->status === 'Selesai' ? 'success' : ($item->status === 'Belum Aktif' ? 'neutral' : 'info'))
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td class="thm-cell-wrap" data-label="Pelatihan"><span class="thm-cell-main__title">{{ $item->title }}</span></td>
                            <td data-label="Peserta">{{ $item->name }}</td>
                            <td data-label="Status">@if ($item->status)<span class="thm-badge thm-badge--{{ $tone }}">{{ $item->status }}</span>@endif</td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->name }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('monitoring/course/detail?id='.$item->id) }}">Detail</a>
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
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'pendaftaran', 'limits' => $list['limit'], 'limit' => $param['limit']])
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
            var name = $('#name').val();
            var certificateNumber = $('#certificate_number').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&name='+encodeURIComponent(name)+'&certificate_number='+encodeURIComponent(certificateNumber)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('monitoring/course/delete') }}',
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
