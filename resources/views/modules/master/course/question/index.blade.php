@extends('layouts.app')

@section('title', 'Daftar Bank Soal')

@section('content')
@php($backUrl = !empty($course->course_id) ? url('master/course/'.$course->course_id.'/sub/index') : url('master/course/index'))
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Master</li>
            <li><a href="{{ url('master/course/index') }}">Pelatihan</a></li>
            @if (!empty($course->course_id))
                <li><a href="{{ $backUrl }}">Sub Pembelajaran</a></li>
            @endif
            <li>{{ $course->title }}</li>
            <li aria-current="page">Bank Soal</li>
        </ol>
        <h2 class="thm-page-header__title">Daftar Bank Soal</h2>
        <p class="thm-page-header__subtitle">Soal untuk {{ $course->title }}. Tambah soal dengan mengunggah format soal (Excel).</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ $backUrl }}" class="btn btn-secondary"><i class="uil uil-arrow-left" aria-hidden="true"></i> Kembali</a>
        <a href="{{ url('files/format-soal.xlsx') }}" class="btn btn-secondary"><i class="uil uil-file-download" aria-hidden="true"></i> Download Format Soal</a>
        <a href="{{ url('master/course/'.$course->id.'/question/form_upload') }}" class="btn btn-primary"><i class="uil uil-upload" aria-hidden="true"></i> Upload Format Soal</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="type">Tipe</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Tipe soal" name="type" id="type" value="{{ $param['type'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="label">Pertanyaan</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari pertanyaan" name="label" id="label" value="{{ $param['label'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field thm-toolbar__field--wide">
            <label class="thm-toolbar__label" for="answers">Pilihan Jawaban</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="Cari pilihan jawaban" name="answers" id="answers" value="{{ $param['answers'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($items->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-question-circle thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Belum ada soal</p>
                <p class="thm-empty__text">Unggah format soal untuk menambahkan soal ke bank soal.</p>
                <a href="{{ url('master/course/'.$course->id.'/question/form_upload') }}" class="btn btn-primary thm-empty__action"><i class="uil uil-upload" aria-hidden="true"></i> Upload Format Soal</a>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Tipe</th>
                        <th>Pertanyaan</th>
                        <th>Pilihan jawaban</th>
                        <th class="text-center">Jawaban benar</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $item)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $items->firstItem() + $key }}</td>
                            <td class="text-nowrap" data-label="Tipe">{{ $item->type }}</td>
                            <td class="thm-cell-wrap" data-label="Pertanyaan">{!! nl2br(e($item->label)) !!}</td>
                            <td class="thm-cell-wrap" data-label="Pilihan jawaban">
                                <span>
                                    @foreach (json_decode($item->answers, true) as $key2 => $answer)
                                        <span class="d-block">Opsi {{ $answer['order'] }}. {{ $answer['label'] }}</span>
                                    @endforeach
                                </span>
                            </td>
                            <td class="text-center text-nowrap" data-label="Jawaban benar"><span class="thm-badge thm-badge--success">Opsi {{ $item->correct_answer }}</span></td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk soal nomor {{ $items->firstItem() + $key }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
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
    @include('modules.general.pagination_table', ['paginator' => $items, 'noun' => 'soal', 'limits' => $list['limit'], 'limit' => $param['limit']])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        function updateFilter() {
            var type = $('#type').val();
            var label = $('#label').val();
            var answers = $('#answers').val();
            var limit = $('#limit').val();
            location.href = '?type='+encodeURIComponent(type)+'&label='+encodeURIComponent(label)+'&answers='+encodeURIComponent(answers)+'&limit='+encodeURIComponent(limit);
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
                        url: '{{ url('master/course/'.$course->id.'/question/delete') }}',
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
