@extends('layouts.app')

@section('title', 'Daftar Kuis')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Daftar Kuis</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-database-alt"></i>
                <h1>Daftar Kuis</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('master/course/'.$course->id.'/quiz/create') }}';">Tambah Kuis</button>
                @if (!empty($course->course_id))
                    <button class="create_btn_dash" style="background: #004282 !important" onclick="window.location.href = '{{ url('master/course/'.$course->course_id.'/sub/index') }}';"><i class="fa fa-arrow-left"></i> Kembali</button>
                @else
                    <button class="create_btn_dash" style="background: #004282 !important" onclick="window.location.href = '{{ url('master/course/index') }}';"><i class="fa fa-arrow-left"></i> Kembali</button>
                @endif

            </div>
        </div>
    </div>
</div>
<div class="row mt-30">
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 50vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Daftar Kuis > {{ $course->title }}</h2>
            </div>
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
                <div class="table-responsive" style="border: none">
                    <table class="table table-bordered ucp-table earning__table">
                        <thead>
                            <tr>
                                <th class="text-center align-middle" rowspan="2">Urutan</th>
                                <th class="text-left align-middle">Judul Kuis</th>
                                <th class="text-center align-middle">Kategori</th>
                                <th class="text-center align-middle" rowspan="2">Durasi</th>
                                <th class="text-center align-middle" rowspan="2">Skor Minimal</th>
                                <th class="text-center align-middle" rowspan="2">Total Soal</th>
                                <th class="text-center align-middle">Status</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Judul Kuis" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Kategori" name="category" id="category" value="{{ $param['category'] }}" onchange="updateFilter()">															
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
                                    <td class="text-center align-middle">{{ $items->firstItem() + $key }}</td>
                                    <td class="text-left align-middle">{{ $item->title }}</td>
                                    <td class="text-center align-middle">{{ $item->category }}</td>
                                    <td class="text-center align-middle">{{ getHourMinuteSecond($item->duration) }}</td>
                                    <td class="text-center align-middle">{{ $item->score_min }}</td>
                                    <td class="text-center align-middle">{{ $item->total_soal }}</td>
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
                                                <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/quiz/edit?id='.$item->id) }}">Ubah</a>
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/'.$course->id.'/quiz/detail?id='.$item->id) }}')">Detail</a>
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
            var title = $('#title').val();
            var category = $('#category').val();
            var status = $('#status').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&category='+encodeURIComponent(category)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('master/course/'.$course->id.'/quiz/active') }}',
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
                        url: '{{ url('master/course/'.$course->id.'/quiz/inactive') }}',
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
