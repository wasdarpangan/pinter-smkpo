@extends('layouts.app')

@section('title', 'Survey')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Survey</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Survey</h2>
            </div>
            <div class="statement_content">
                <div class="col-md-6 mb-2 form-inline">
                    <label class="my-1 mr-2">Tampilkan Data</label>
                    <select class="custom-select my-1 mr-sm-2" id="limit" onchange="updateFilter()">
                        @foreach ($list['limit'] as $limit_val)
                            <option value="{{ $limit_val }}" {{ ($limit_val == $param['limit']) ? 'selected' : '' }}>{{ $limit_val }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="table-responsive" style="border: none">
                    <table class="table table-bordered ucp-table earning__table">
                        <thead>
                            <tr>
                                <th class="text-center align-middle">Urutan</th>
                                <th class="text-left align-middle">Label Survey</th>
                                <th class="text-left align-middle">Jenis Survey</th>
                                <th class="text-left align-middle">Status</th>
                                <th class="text-center align-middle">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center align-middle">
                                    <a href="{{ url('master/survey/create') }}" class="btn btn-sm btn-primary" title="Tambah Data Baru"><i class="fas fa-plus-square"></i></a>
                                </td>
                                <td class="text-center align-middle">
                                    <input type="text" class="form-control form-control-sm" placeholder="Label Survey" id="label" value="{{ $param['label'] }}" onchange="updateFilter()">
                                </td>
                                <td class="text-center align-middle">
                                    {{ html()->select('type', $list['type'], $param['type'])->attributes(['class' => 'form-control form-control-sm', 'id' => 'type', 'onchange' => 'updateFilter()']) }}
                                </td>
                                <td class="text-center align-middle">
                                    {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'form-control form-control-sm', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
                                </td>
                                <td class="text-center align-middle"></td>
                            </tr>
                            @forelse ($items as $key => $item)
                                <tr>
                                    <td class="text-center align-middle">{{ $item->order }}</td>
                                    <td class="text-left align-middle">{{ $item->label }}</td>
                                    <td class="text-left align-middle">{{ $item->type }}</td>
                                    <td class="text-center align-middle">
                                        @if ($item->deleted_at)
                                            <span class="badge bg-danger text-white">Tidak Aktif</span>
                                        @else
                                            <span class="badge bg-success text-white">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                Opsi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="{{ url('master/survey/edit?id='.$item->id) }}">Ubah</a>
                                                @if ($item->deleted_at)
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="swalActive('{{ getEncryptId($item->id) }}')">Aktifkan</a>
                                                @else
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="swalInactive('{{ getEncryptId($item->id) }}')">Non Aktifkan</a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="5">- Data tidak tersedia -</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $items->appends(request()->query())->links('modules.general.pagination') }}
            </div>
        </div>
    </div>            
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
            var type = $('#type').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?label='+encodeURIComponent(label)+'&type='+encodeURIComponent(type)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('master/survey/active') }}',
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
                title: "Apakah Anda yakin?",
                text: "Anda tidak akan dapat membatalkan ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, nonaktifkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/survey/inactive') }}',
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
