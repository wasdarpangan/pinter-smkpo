@extends('layouts.app')

@section('title', 'Daftar Materi')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Daftar Materi</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-database-alt"></i>
                <h1>Daftar Materi</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('master/course/'.$course->id.'/content/create') }}';">Tambah Materi</button>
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
                <h2>Daftar Materi Pembelajaran {{ $course->title }}</h2>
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
                                <th class="text-center align-middle" rowspan="2">No</th>
                                <th class="text-left align-middle">Judul Materi</th>
                                <th class="text-left align-middle">Deskripsi</th>
                                <th class="text-center align-middle" rowspan="2">File<br>Materi</th>
                                <th class="text-center align-middle" rowspan="2">File<br>Size</th>
                                <th class="text-center align-middle" rowspan="2">File<br>Ext</th>
                                <th class="text-center align-middle" rowspan="2">Tipe</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Judul Materi" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $key => $item)
                                @php
                                    if (count($item->courseUserContents) > 0) {
                                        $open = 'Akan menghapus materi ini?<br><br>Materi pada transaksi masing-masing peserta akan ikut terhapus juga!';
                                    } else {
                                        $open = 'You won`t be able to revert this!';
                                    }
                                @endphp
                                <tr>
                                    <td class="text-center align-middle">{{ $items->firstItem() + $key }}</td>
                                    <td class="text-left align-middle">{{ $item->title }}</td>
                                    <td class="text-left align-middle">{!! nl2br(e($item->description)) !!}</td>
                                    <td class="text-center align-middle">
                                        @if ($item->file)
                                            <a href="{{ url('master/course/'.$course->id.'/content/file?id='.$item->id) }}" class="btn btn-sm btn-success" target="_blank" rel="noopener"><i class="fa fa-download"></i></a>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if ($item->file_size)
                                            {{ number_format(getSizeMb($item->file_size), 2) }} MB
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">{{ $item->file_type ? '.'.$item->file_type : '' }}</td>
                                    <td class="text-center align-middle">
                                        {{ $item->type }}
                                        @if ($item->duration_iframe)
                                            ({{ ($item->duration_iframe / 60) }} Menit)
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                Opsi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="{{ url('master/course/'.$course->id.'/content/edit?id='.$item->id) }}">Ubah</a>
                                                {{-- <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/'.$course->id.'/content/detail?id='.$item->id) }}')">Detail</a> --}}
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="swalDelete('{{ $open }}','{{ getEncryptId($item->id) }}')">Hapus</a>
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
            var description = $('#description').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&description='+encodeURIComponent(description)+'&limit='+encodeURIComponent(limit);
        }

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function swalDelete(open, id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah anda yakin?',
                html: open,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/'.$course->id.'/content/delete') }}',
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
