@extends('layouts.app')

@section('title', 'Daftar Tiket Pelaporan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li aria-current="page">Tiket Pelaporan</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Tiket Pelaporan</h2>
        <p class="thm-page-header__subtitle">Tiket dari peserta beserta status tindak lanjutnya.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('ticket/export') }}" class="btn btn-secondary"><i class="uil uil-file-export" aria-hidden="true"></i> Export</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="code">Kode</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Kode" name="code" id="code" value="{{ $param['code'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="subject">Judul</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Judul" name="subject" id="subject" value="{{ $param['subject'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="description">Deskripsi</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="status">Status</label>
            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'custom-select', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="respond">Hasil Tindak Lanjut</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Hasil Tindak Lanjut" name="respond" id="respond" value="{{ $param['respond'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-windsock thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Tidak ada tiket</p>
                <p class="thm-empty__text">Tidak ada tiket yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kode</th>
                        <th>Judul &amp; deskripsi</th>
                        <th class="text-center">Dokumen</th>
                        <th>Status</th>
                        <th>Hasil Tindak Lanjut</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        @php($tone = ['OPEN' => 'warning', 'ON_PROCESS' => 'info', 'DONE' => 'success'][$item->status] ?? 'neutral')
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td class="text-nowrap" data-label="Kode">{{ $item->code }}</td>
                            <td class="thm-ticket-cell" data-label="Judul">
                                <span><strong>{{ $item->subject }}</strong><small class="d-block text-muted">{!! nl2br(e($item->description)) !!}</small></span>
                            </td>
                            <td class="text-center" data-label="Dokumen">
                                @if ($item->file_support)
                                    <a href="{{ route('file.ticket', ['ticket' => $item->id]) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener" aria-label="Unduh dokumen pendukung"><i class="uil uil-file-download" aria-hidden="true"></i></a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td data-label="Status"><span class="thm-badge thm-badge--{{ $tone }}">{{ $item->status }}</span></td>
                            <td class="thm-cell-wrap" data-label="Tindak lanjut">@if ($item->respond)<span>{!! nl2br(e($item->respond)) !!}</span>@else<span class="text-muted">Belum ada</span>@endif</td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk tiket {{ $item->code }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('ticket/edit_status?id='.$item->id) }}">Ubah Status</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'tiket', 'limits' => $list['limit'], 'limit' => $param['limit']])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function updateFilter() {
            var code = $('#code').val();
            var subject = $('#subject').val();
            var description = $('#description').val();
            var status = $('#status').val();
            var respond = $('#respond').val();
            var limit = $('#limit').val();
            location.href = '?code='+encodeURIComponent(code)+'&subject='+encodeURIComponent(subject)+'&description='+encodeURIComponent(description)+'&status='+encodeURIComponent(status)+'&respond='+encodeURIComponent(respond)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('ticket/delete') }}',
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
