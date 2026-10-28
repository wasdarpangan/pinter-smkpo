@extends('layouts.app')

@section('title', 'Daftar Tiket Pelaporan')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-windsock"></i> Daftar Tiket Pelaporan</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-windsock"></i>
                <h1>Daftar Tiket Pelaporan</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('ticket/export') }}';">Export</button>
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
                                <th class="text-center align-middle">Kode</th>
                                <th class="text-left align-middle">Judul</th>
                                <th class="text-left align-middle">Deskripsi</th>
                                <th class="text-center align-middle" rowspan="2">Dokumen Pendukung</th>
                                <th class="text-center align-middle">Status</th>
                                <th class="text-left align-middle">Hasil Tindak Lanjut</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Kode" name="code" id="code" value="{{ $param['code'] }}" onchange="updateFilter()">                                                         
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Judul" name="subject" id="subject" value="{{ $param['subject'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui search focus">
                                        <div class="ui hj145 dropdown prompt srch_explore selection" style="width:100%">
                                            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'prompt srch_explore', 'id' => 'status', 'onchange' => 'updateFilter()']) }}
                                            <i class="dropdown icon"></i>
                                            <div class="default text">ALL</div>
                                            <div class="menu" tabindex="-1">
                                                @foreach ($list['status'] as $key => $item)
                                                    <div class="item" data-value="{{$key}}">{{$item}}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Hasil Tindak Lanjut" name="respond" id="respond" value="{{ $param['respond'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>                            
                            @forelse ($items as $key => $item)
                                <tr>
                                    <td class="text-center align-middle">{{ $items->firstItem() + $key }}</td>
                                    <td class="text-center align-middle">{{ $item->code }}</td>
                                    <td class="text-left align-middle">{{ $item->subject }}</td>
                                    <td class="text-left align-middle">{!! nl2br(e($item->description)) !!}</td>
                                    <td class="text-center align-middle">
                                        @if ($item->file_support)
                                            <a href="{{ url('storage/'.$item->file_support) }}" class="btn btn-sm btn-success" target="_blank"><i class="fa fa-download"></i></a>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">{{ $item->status }}</td>
                                    <td class="text-left align-middle">{!! nl2br(e($item->respond)) !!}</td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                Opsi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="{{ url('ticket/edit_status?id='.$item->id) }}">Ubah Status</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="8">- Data tidak tersedia -</td>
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
