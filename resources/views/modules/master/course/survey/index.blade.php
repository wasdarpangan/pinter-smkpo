@extends('layouts.app')

@section('title', 'Daftar Survey')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            <li>{{ $course->title }}</li>
            <li aria-current="page">Survey</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Survey</h2>
        <p class="thm-page-header__subtitle">Pertanyaan survey (evaluasi pembelajaran) pada {{ $course->title }}.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('master/course/index') }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
        <a href="{{ url('master/course/'.$course->id.'/survey/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Survey</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="label">Label</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari label survey" name="label" id="label" value="{{ $param['label'] }}" onchange="updateFilter()">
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
                <i class="uil uil-comment-question thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada pertanyaan survey</p>
                <p class="thm-empty__text">Tidak ada pertanyaan survey yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th class="text-center">Urutan</th>
                        <th>Label survey</th>
                        <th>Status</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $key+1 }}</td>
                            <td class="text-center" data-label="Urutan">{{ $item->order }}</td>
                            <td class="thm-cell-wrap" data-label="Label survey">{{ $item->label }}</td>
                            <td data-label="Status">
                                @if ($item->deleted_at)
                                    <span class="thm-badge thm-badge--neutral">Tidak Aktif</span>
                                @else
                                    <span class="thm-badge thm-badge--success">Aktif</span>
                                @endif
                            </td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk survey urutan {{ $item->order }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/survey/edit?id='.$item->id) }}">Ubah</a>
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
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'pertanyaan', 'limits' => $list['limit'], 'limit' => $param['limit']])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function updateFilter() {
            var label = $('#label').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?label='+encodeURIComponent(label)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('master/course/'.$course->id.'/survey/active') }}',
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
                        url: '{{ url('master/course/'.$course->id.'/survey/inactive') }}',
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
