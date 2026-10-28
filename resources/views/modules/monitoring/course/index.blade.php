@extends('layouts.app')

@section('title', 'Pemantauan Pelatihan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Pemantauan Pelatihan</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-database-alt"></i>
                <h1>Pemantauan Pelatihan</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.open('{{ url('monitoring/course/certificate_export') }}', '_blank')">Export Sertifikat</button>
            </div>
        </div>
    </div>
</div>
<div class="row mt-30">
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 50vh;">
        <div class="top_countries">
            <div class="statement_content">
                <div class="row">
                    <div class="col-md-6 mb-2 form-inline">
                        <label class="my-1 mr-2">Tampilkan Data</label>
                        <select class="custom-select my-1 mr-sm-2" id="limit" onchange="updateFilter()">
                            @foreach ($list['limit'] as $limit_val)
                                <option value="{{ $limit_val }}" {{ ($limit_val == $param['limit']) ? 'selected' : '' }}>{{ $limit_val }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="table-responsive" style="border: none;">    
                    <table class="table table-bordered ucp-table earning__table">
                        <thead>
                            <tr>
                                <th class="text-center align-middle" rowspan="2">No</th>
                                <th class="text-left align-middle">Judul Pelatihan</th>
                                <th class="text-left align-middle">Nama Peserta</th>
                                <th class="text-left align-middle">Status</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Judul Pelatihan" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">				
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Nama Peserta" name="name" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">				
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui search focus">
                                        <div class="ui hj145 dropdown prompt srch_explore selection" style="width:100%">
                                            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'prompt srch_explore', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
                                            <i class="dropdown icon"></i>
                                            <div class="default text">Semua</div>
                                            <div class="menu" tabindex="-1">
                                                @foreach ($list['status'] as $key => $item)
                                                    <div class="item" data-value="{{$key}}">{{$item}}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>                            
                            @forelse ($items as $key => $item)
                                <tr>
                                    <td class="text-center align-middle">{{ $key+1 }}</td>
                                    <td class="text-left align-middle">{{ $item->title }}</td>
                                    <td class="text-left align-middle">{{ $item->name }}</td>
                                    <td class="text-center align-middle">{{ $item->status }}</td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                Opsi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="{{ url('monitoring/course/detail?id='.$item->id) }}">Detail</a>
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($item->id) }}')">Hapus</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="6">- Data tidak tersedia -</td>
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
            var title = $('#title').val();
            var name = $('#name').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&name='+encodeURIComponent(name)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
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
