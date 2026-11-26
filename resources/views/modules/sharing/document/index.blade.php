@extends('layouts.app')

@section('title', 'Dokumen')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Informasi SMKPO</li>
            <li aria-current="page">Dokumen</li>
        </ol>
        <h2 class="thm-page-header__title">Dokumen</h2>
        <p class="thm-page-header__subtitle">Kategori (folder) dokumen yang dibagikan di Pusat Informasi.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('sharing/document/category') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Kategori</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="table-responsive">
        @if ($data->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-folder thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada kategori dokumen</p>
                <p class="thm-empty__text">Kategori akan tampil di sini setelah ditambahkan.</p>
                <a href="{{ url('sharing/document/category') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Kategori</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Diunggah</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $key => $item)
                        <tr>
                            <td data-label="Nama">
                                <div class="thm-cell-main">
                                    <span class="thm-cell-main__avatar" aria-hidden="true"><i class="uil uil-folder"></i></span>
                                    <a class="thm-cell-main__title thm-cell-main__text" href="{{ url('sharing/document/view?id='.$item->id) }}">{{ $item->title }}</a>
                                </div>
                            </td>
                            <td data-label="Kategori">
                                @if ($item->category == 1)
                                    <span class="thm-badge thm-badge--info">Public</span>
                                @else
                                    <span class="thm-badge thm-badge--neutral">&#128274; Private</span>
                                @endif
                            </td>
                            <td class="text-nowrap" data-label="Diunggah">{{ IndonesianDateTime($item->created_at) }}</td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $item->title }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('sharing/document/view?id='.$item->id) }}">Buka</a>
                                        <a class="dropdown-item" href="{{ url('sharing/document/edit-category?id=' . $item->id) }}">Ubah</a>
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
    @if ($data->isNotEmpty())
        <div class="thm-pager">
            <p class="thm-pager__info">{{ $data->count() }} kategori</p>
        </div>
    @endif
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function swalDelete(id) {
            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success mb-2',
                    cancelButton: 'btn btn-outline-danger mr-2 mb-2'
                },
                buttonsStyling: false
            });

            swalWithBootstrapButtons.fire({
                title: "Apakah Anda yakin?",
                text: "Anda tidak akan dapat mengembalikan ini!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, hapus!",
                cancelButtonText: "Tidak, batalkan!",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('sharing/document/destroy-category') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Dihapus!",
                                text: "Data anda telah dihapus.",
                                icon: "success",
                            }).then(function(result) {
                                if (result.value) {
                                    location.reload();
                                }
                            });
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, ' + exception.statusText,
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
