@extends('layouts.app')

@section('title', 'Pemantauan Ulasan')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li>Pemantauan</li>
            <li aria-current="page">Ulasan</li>
        </ol>
        <h2 class="thm-page-header__title">Pemantauan Ulasan</h2>
        <p class="thm-page-header__subtitle">Rating dan ulasan peserta setelah menyelesaikan pelatihan.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('monitoring/ulasan/export') }}" target="_blank" rel="noopener" class="btn btn-secondary"><i class="uil uil-file-export" aria-hidden="true"></i> Export Ulasan</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="title">Judul Pelatihan</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari judul pelatihan" name="title" id="title" value="{{ $param['title'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="name">Nama Peserta</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari nama peserta" name="name" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="rating">Rating</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Rating" name="rating" id="rating" value="{{ $param['rating'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-star thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada ulasan</p>
                <p class="thm-empty__text">Tidak ada ulasan yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Judul Pelatihan</th>
                        <th>Nama Peserta</th>
                        <th>Rating</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = ($items->currentPage() - 1) * $items->perPage() + 1; @endphp
                    @foreach ($items as $item)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $no++ }}</td>
                            <td class="thm-cell-wrap" data-label="Pelatihan"><span class="thm-cell-main__title">{{ $item->title }}</span></td>
                            <td data-label="Peserta">{{ $item->user_name }}</td>
                            <td class="text-nowrap" data-label="Rating"><i class="uil uil-star text-warning" aria-hidden="true"></i> {{ $item->rating }}</td>
                            <td class="text-right" data-label="Aksi">
                                <a href="{{ url('monitoring/ulasan/detail?id='.$item->id) }}" class="btn btn-sm btn-info"><i class="uil uil-eye" aria-hidden="true"></i> Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'ulasan', 'limits' => $list['limit'], 'limit' => $param['limit']])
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
            var rating = $('#rating').val();
            var limit = $('#limit').val();
            location.href = '?title='+encodeURIComponent(title)+'&name='+encodeURIComponent(name)+'&rating='+encodeURIComponent(rating)+'&limit='+encodeURIComponent(limit);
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
