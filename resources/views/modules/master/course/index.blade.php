@extends('layouts.app')

@section('title', 'Daftar Pembelajaran')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> Daftar Pembelajaran</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-database-alt"></i>
                <h1>Daftar Pembelajaran</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('master/course/create') }}';">Tambah Pembelajaran</button>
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
                                <th class="text-center align-middle" rowspan="2">Urutan</th>
                                <th class="text-left align-middle">Judul Pembelajaran</th>
                                <th class="text-left align-middle">Deskripsi</th>
                                <th class="text-center align-middle" rowspan="2">Gambar</th>
                                <th class="text-left align-middle">Kategori</th>
                                <th class="text-center align-middle" rowspan="2">Publish</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Judul Pembelajaran" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Deskripsi" name="description" id="description" value="{{ $param['description'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Kategori" name="category" id="category" value="{{ $param['category'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>                            
                            @forelse ($items as $key => $item)
                                <tr>
                                    <td class="text-center align-middle">{{ $item->order }}</td>
                                    <td class="text-left align-middle">
                                        {{ $item->title }}<br><span class="badge bg-info text-white">{{ getTypeLabelCourse($item->type) }}</span>
                                    </td>
                                    <td class="text-left align-middle">{!! nl2br(e($item->description)) !!}</td>
                                    <td class="text-center align-middle">
                                        <img src="{{ url('storage/'.$item->image) }}" alt="Thumbnail" height="50">
                                    </td>
                                    <td class="text-left align-middle">{{ $item->category }}</td>
                                    <td class="text-center align-middle">{{ $item->published_at ? 'Ya' : 'Tidak' }}</td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                                                Opsi
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @if (!$item->published_at)
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="swalPublish('{{ getEncryptId($item->id) }}')">Publish</a>
                                                @else
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="swalUnpublish('{{ getEncryptId($item->id) }}')">Batal Publish</a>
                                                @endif
                                                <a class="dropdown-item" href="{{ url('master/course/certificate?id='.$item->id) }}">Sertifikat</a>
                                                <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/survey/index') }}">Survey</a>
                                                <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/quiz/index') }}">Kuis</a>
                                                <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/question/index') }}">Bank Soal</a>
                                                @if ($item->type == 'Many')
                                                    <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/sub/index') }}">Sub Pembelajaran</a>
                                                @else
                                                    <a class="dropdown-item" href="{{ url('master/course/'.$item->id.'/content/index') }}">Materi</a>
                                                @endif
                                                <a class="dropdown-item" href="{{ url('master/course/edit?id='.$item->id) }}">Ubah</a>
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('master/course/detail?id='.$item->id) }}')">Detail</a>
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($item->id) }}')">Hapus</a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="7">- Data tidak tersedia -</td>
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
            var category = $('#category').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&description='+encodeURIComponent(description)+'&category='+encodeURIComponent(category)+'&limit='+encodeURIComponent(limit);
        }

        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success mb-2',
                cancelButton: 'btn btn-outline-danger mr-2 mb-2'
            },
            buttonsStyling: false
        });

        function swalPublish(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Akan menerbitkan pelatihan tersebut di menu Course peserta!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, terbitkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/publish') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            if (data.status == 'OK') {
                                swalWithBootstrapButtons.fire({
                                    title: "Sukses!",
                                    text: "Pelatihan tersebut berhasil diterbitkan di menu Course peserta.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) {
                                        location.reload();
                                    }
                                });
                            } else {
                                swalWithBootstrapButtons.fire({
                                    title: "Gagal!",
                                    html: data.message,
                                    icon: "error",
                                }).then(function (result) {
                                    if (result.value) {
                                        location.reload();
                                    }
                                });
                            }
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

        function swalUnpublish(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Akan membatalkan penerbitan pelatihan tersebut di menu Course peserta!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, lanjutkan!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/unpublish') }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Sukses!",
                                text: "Pelatihan tersebut berhasil dibatalkan penerbitannya di menu Course peserta.",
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

        function swalDelete(id) {
            swalWithBootstrapButtons.fire({
                title: 'Apakah Anda yakin?',
                text: "Anda tidak akan dapat membatalkan operasi ini!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Tidak, batalkan!',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('master/course/delete') }}',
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
                        text: "Data anda aman :)",
                        icon: "error",
                    });
                }
            });
        }
    </script>
@endsection
