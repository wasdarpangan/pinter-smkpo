@extends('layouts.app')

@section('title', 'Dokumen')

@section('content')
    <div class="row">
        <div class="col-lg-12 mb-30">
            <h2 class="st_title mb-0"><i class="uil uil-file"></i> Dokumen</h2>
        </div>
        <div class="col-md-12">
            <div class="card_dash1">
                <div class="card_dash_left1">
                    <i class="uil uil-file"></i>
                    <h1>Dokumen</h1>
                </div>
                <div class="card_dash_right1">
                    <button class="create_btn_dash"
                        onclick="window.location.href = '{{ url('sharing/document/category') }}';">Tambah Kategori</button>
                </div>
            </div>
        </div>
    </div>
    <div class="row mt-30">
        @include('layouts.notification')
        <div class="col-lg-12" style="min-height: 70vh;">
            <div class="top_countries">
                <div class="statement_content">
                    <div class="row">

                    </div>
                    <div class="table-responsive" style="border: none;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="type"></th>
                                    <th class="name truncate">Nama</th>
                                    <th class="date">Kategori</th>
                                    <th class="date">Uploaded</th>
                                    <th class="size">Size</th>
                                    <th class="size">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $key => $item)
                                    <tr>
                                        <td class="type"><i class="fa fa-folder text-primary"></i></td>
                                        <td class="name truncate">
                                            <a
                                                href="{{ url('sharing/document/view?id='.$item->id) }}">{{ $item->title }}</a>
                                        </td>
                                        <td class="date">{{ $item->category == 1 ? 'Public' : 'Private' }}</td>
                                        <td class="date">{{ IndonesianDateTime($item->created_at) }}</td>
                                        <td class="size">--</td>
                                        <td class="size">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-secondary dropdown-toggle"
                                                    data-toggle="dropdown" data-boundary="window" aria-haspopup="true"
                                                    aria-expanded="false">
                                                    Opsi
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <a class="dropdown-item"
                                                        href="{{ url('sharing/document/edit-category?id=' . $item->id) }}">Ubah</a>
                                                    <a class="dropdown-item" href="javascript:void(0);"
                                                        onclick="swalDelete('{{ getEncryptId($item->id) }}')">Hapus</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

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
        function swalDelete(id) {
            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success mb-2',
                    cancelButton: 'btn btn-outline-danger mr-2 mb-2'
                },
                buttonsStyling: false
            });

            swalWithBootstrapButtons.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, delete it!",
                cancelButtonText: "No, cancel!",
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
                                title: "Deleted!",
                                text: "Your data has been deleted.",
                                icon: "success",
                            }).then(function(result) {
                                if (result.value) {
                                    location.reload();
                                }
                            });
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Failed',
                                text: 'Error, ' + exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Cancelled",
                        text: "Your imaginary file is safe :)",
                        icon: "error",
                    });
                }
            });
        }
    </script>
@endsection
