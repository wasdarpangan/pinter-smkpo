@extends('layouts.app')

@section('title', 'Daftar Tiket Pelaporan')

@section('content')
<div class="thm-page-header">
    <div>
        <h2 class="thm-page-header__title"><i class="uil uil-windsock" aria-hidden="true"></i> Tiket Pelaporan</h2>
        <p class="thm-page-header__subtitle">Laporkan kendala penggunaan aplikasi dan pantau tindak lanjutnya.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('ticket/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Buat Tiket</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card">
    <div class="thm-table-card__toolbar">
        <h3 class="dsb-section__title mb-0">Daftar Tiket</h3>
        <div class="form-inline">
            <label class="mr-2 small text-muted" for="limit">Tampilkan</label>
            <select class="custom-select custom-select-sm" id="limit" onchange="updateFilter()">
                @foreach ($list['limit'] as $limit_val)
                    <option value="{{ $limit_val }}" {{ ($limit_val == $param['limit']) ? 'selected' : '' }}>{{ $limit_val }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @if ($items->isEmpty())
        <div class="thm-empty">
            <i class="uil uil-windsock thm-empty__icon" aria-hidden="true"></i>
            <p class="thm-empty__title">Belum ada tiket</p>
            <p class="thm-empty__text">Tiket yang Anda buat akan tampil di sini beserta status tindak lanjutnya.</p>
            <div class="thm-empty__action"><a href="{{ url('ticket/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Buat Tiket</a></div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kode</th>
                        <th>Judul &amp; deskripsi</th>
                        <th class="text-center">Dokumen</th>
                        <th>Status</th>
                        <th>Hasil Tindak Lanjut</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        @php($tone = ['OPEN' => 'warning', 'ON_PROCESS' => 'info', 'DONE' => 'success'][$item->status] ?? 'neutral')
                        <tr>
                            <td class="text-center align-middle thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td class="align-middle text-nowrap" data-label="Kode">{{ $item->code }}</td>
                            <td class="align-middle thm-ticket-cell" data-label="Judul">
                                <span><strong>{{ $item->subject }}</strong><small class="d-block text-muted">{!! nl2br(e($item->description)) !!}</small></span>
                            </td>
                            <td class="text-center align-middle" data-label="Dokumen">
                                @if ($item->file_support)
                                    <a href="{{ route('file.ticket', ['ticket' => $item->id]) }}" class="btn btn-sm btn-info" target="_blank" rel="noopener" aria-label="Unduh dokumen pendukung"><i class="uil uil-file-download" aria-hidden="true"></i></a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="align-middle" data-label="Status"><span class="thm-badge thm-badge--{{ $tone }}">{{ $item->status }}</span></td>
                            <td class="align-middle" data-label="Tindak lanjut">@if ($item->respond){!! nl2br(e($item->respond)) !!}@else<span class="text-muted">Belum ada</span>@endif</td>
                            <td class="text-right align-middle" data-label="Aksi">
                                @if ($item->status == 'OPEN')
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                            Opsi
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            <a class="dropdown-item" href="{{ url('ticket/edit?id='.$item->id) }}">Ubah</a>
                                            <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($item->id) }}')">Hapus</a>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="thm-table-card__footer">
                {{ $items->appends(request()->query())->links('modules.general.pagination') }}
            </div>
        @endif
    @endif
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function updateFilter() {
            var limit = $('#limit').val();
            location.href = '?limit='+encodeURIComponent(limit);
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
