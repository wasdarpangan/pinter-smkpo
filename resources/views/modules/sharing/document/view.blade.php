@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="row">
        <div class="col-lg-12 mb-30">
            <h2 class="st_title mb-0"><i class="uil uil-file"></i> {{ $title }}</h2>
        </div>
        <div class="col-md-12">
            <div class="card_dash1">
                <div class="card_dash_left1">
                    <i class="uil uil-file"></i>
                    <h1>{{ $title }}</h1>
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
                        <div class="col-lg-12">
                            <p>
                                <a class="btn btn-success" href="{{ url('sharing/document/category?id='.$category->id) }}"><i
                                        class="fa fa-folder-open"></i> Tambah Kategori</a>
                                <a class="btn btn-info" href="javascript:void(0);"
                                    onclick="$('#document-dropzone').attr('style','display:block');return true;"><i
                                        class="fa fa-plus"></i> Upload Dokumen</a>
                                <a class="btn btn-danger" href="javascript:void(0);"
                                    onclick="swalDeleteCategory('{{ getEncryptId($category->id) }}')" class="glyphicon glyphicon-trash"></span> Hapus</a>
                            </p>
                        </div>
                    </div>
                    <p>
                    <div class="needsclick dropzone" id="document-dropzone" style="display:none">
            <div class="dz-message" data-dz-message><span>Tarik dan letakkan dokumen di sini untuk mengunggah<br>{{ uploadPolicy()->hint('sharing') }}</span></div>
                    </div>
                    </p>
                    <div class="mt-10"></div>
                    <div class="table-responsive" style="border: none;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="type"></th>
                                    <th class="name truncate">Nama</th>
                                    <th class="date">Kategori</th>
                                    <th class="date">Diunggah Pada</th>
                                    <th class="size">Ukuran Dokumen</th>
                                    <th class="size">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $key => $item)
                                    <tr>
                                        <td class="type"><i class="fa fa-folder text-primary"></i></td>
                                        <td class="name truncate">
                                            <a
                                                href="{{ url('sharing/document/view?id=' . $item->id) }}">{{ $item->title }}</a>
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
                                @foreach ($file as $key => $item)
                                    <tr>
                                        <td class="type"><i class="fa fa-folder text-primary"></i></td>
                                        <td class="name truncate">
                                            <a
                                                href="{{ url('storage/' . $item->file) }}" target='_blank'>{{ $item->title }}</a>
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.5.1/min/dropzone.min.css" rel="stylesheet" />
    <style>
        .dropzone,
        .dropzone * {
            box-sizing: border-box
        }

        .dropzone {
            min-height: 150px;
            border: 2px solid rgba(0, 0, 0, .3);
            background: #fff;
            padding: 20px 20px
        }

        .dropzone.dz-clickable {
            cursor: pointer
        }

        .dropzone.dz-clickable * {
            cursor: default
        }

        .dropzone.dz-clickable .dz-message,
        .dropzone.dz-clickable .dz-message * {
            cursor: pointer
        }

        .dropzone.dz-started .dz-message {
            display: none
        }

        .dropzone.dz-drag-hover {
            border-style: solid
        }

        .dropzone.dz-drag-hover .dz-message {
            opacity: .5
        }

        .dropzone .dz-message {
            text-align: center;
            margin: 2em 0
        }

        .dropzone .dz-message .dz-button {
            background: 0 0;
            color: inherit;
            border: none;
            padding: 0;
            font: inherit;
            cursor: pointer;
            outline: inherit
        }

        .dropzone .dz-preview {
            position: relative;
            display: inline-block;
            vertical-align: top;
            margin: 16px;
            min-height: 100px
        }

        .dropzone .dz-preview:hover {
            z-index: 1000
        }

        .dropzone .dz-preview:hover .dz-details {
            opacity: 1
        }

        .dropzone .dz-preview.dz-file-preview .dz-image {
            border-radius: 20px;
            background: #999;
            background: linear-gradient(to bottom, #eee, #ddd)
        }

        .dropzone .dz-preview.dz-file-preview .dz-details {
            opacity: 1
        }

        .dropzone .dz-preview.dz-image-preview {
            background: #fff
        }

        .dropzone .dz-preview.dz-image-preview .dz-details {
            -webkit-transition: opacity .2s linear;
            -moz-transition: opacity .2s linear;
            -ms-transition: opacity .2s linear;
            -o-transition: opacity .2s linear;
            transition: opacity .2s linear
        }

        .dropzone .dz-preview .dz-remove {
            font-size: 14px;
            text-align: center;
            display: block;
            cursor: pointer;
            border: none
        }

        .dropzone .dz-preview .dz-remove:hover {
            text-decoration: underline
        }

        .dropzone .dz-preview:hover .dz-details {
            opacity: 1
        }

        .dropzone .dz-preview .dz-details {
            z-index: 20;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            font-size: 13px;
            min-width: 100%;
            max-width: 100%;
            padding: 2em 1em;
            text-align: center;
            color: rgba(0, 0, 0, .9);
            line-height: 150%
        }

        .dropzone .dz-preview .dz-details .dz-size {
            margin-bottom: 1em;
            font-size: 16px
        }

        .dropzone .dz-preview .dz-details .dz-filename {
            white-space: nowrap
        }

        .dropzone .dz-preview .dz-details .dz-filename:hover span {
            border: 1px solid rgba(200, 200, 200, .8);
            background-color: rgba(255, 255, 255, .8)
        }

        .dropzone .dz-preview .dz-details .dz-filename:not(:hover) {
            overflow: hidden;
            text-overflow: ellipsis
        }

        .dropzone .dz-preview .dz-details .dz-filename:not(:hover) span {
            border: 1px solid transparent
        }

        .dropzone .dz-preview .dz-details .dz-filename span,
        .dropzone .dz-preview .dz-details .dz-size span {
            background-color: rgba(255, 255, 255, .4);
            padding: 0 .4em;
            border-radius: 3px
        }

        .dropzone .dz-preview:hover .dz-image img {
            -webkit-transform: scale(1.05, 1.05);
            -moz-transform: scale(1.05, 1.05);
            -ms-transform: scale(1.05, 1.05);
            -o-transform: scale(1.05, 1.05);
            transform: scale(1.05, 1.05);
            -webkit-filter: blur(8px);
            filter: blur(8px)
        }

        .dropzone .dz-preview .dz-image {
            border-radius: 20px;
            overflow: hidden;
            width: 120px;
            height: 120px;
            position: relative;
            display: block;
            z-index: 10
        }

        .dropzone .dz-preview .dz-image img {
            display: block
        }

        .dropzone .dz-preview.dz-success .dz-success-mark {
            -webkit-animation: passing-through 3s cubic-bezier(.77, 0, .175, 1);
            -moz-animation: passing-through 3s cubic-bezier(.77, 0, .175, 1);
            -ms-animation: passing-through 3s cubic-bezier(.77, 0, .175, 1);
            -o-animation: passing-through 3s cubic-bezier(.77, 0, .175, 1);
            animation: passing-through 3s cubic-bezier(.77, 0, .175, 1)
        }

        .dropzone .dz-preview.dz-error .dz-error-mark {
            opacity: 1;
            -webkit-animation: slide-in 3s cubic-bezier(.77, 0, .175, 1);
            -moz-animation: slide-in 3s cubic-bezier(.77, 0, .175, 1);
            -ms-animation: slide-in 3s cubic-bezier(.77, 0, .175, 1);
            -o-animation: slide-in 3s cubic-bezier(.77, 0, .175, 1);
            animation: slide-in 3s cubic-bezier(.77, 0, .175, 1)
        }

        .dropzone .dz-preview .dz-error-mark,
        .dropzone .dz-preview .dz-success-mark {
            pointer-events: none;
            opacity: 0;
            z-index: 500;
            position: absolute;
            display: block;
            top: 50%;
            left: 50%;
            margin-left: -27px;
            margin-top: -27px
        }

        .dropzone .dz-preview .dz-error-mark svg,
        .dropzone .dz-preview .dz-success-mark svg {
            display: block;
            width: 54px;
            height: 54px
        }

        .dropzone .dz-preview.dz-processing .dz-progress {
            opacity: 1;
            -webkit-transition: all .2s linear;
            -moz-transition: all .2s linear;
            -ms-transition: all .2s linear;
            -o-transition: all .2s linear;
            transition: all .2s linear
        }

        .dropzone .dz-preview.dz-complete .dz-progress {
            opacity: 0;
            -webkit-transition: opacity .4s ease-in;
            -moz-transition: opacity .4s ease-in;
            -ms-transition: opacity .4s ease-in;
            -o-transition: opacity .4s ease-in;
            transition: opacity .4s ease-in
        }

        .dropzone .dz-preview:not(.dz-processing) .dz-progress {
            -webkit-animation: pulse 6s ease infinite;
            -moz-animation: pulse 6s ease infinite;
            -ms-animation: pulse 6s ease infinite;
            -o-animation: pulse 6s ease infinite;
            animation: pulse 6s ease infinite
        }

        .dropzone .dz-preview .dz-progress {
            opacity: 1;
            z-index: 1000;
            pointer-events: none;
            position: absolute;
            height: 16px;
            left: 50%;
            top: 50%;
            margin-top: -8px;
            width: 80px;
            margin-left: -40px;
            background: rgba(255, 255, 255, .9);
            -webkit-transform: scale(1);
            border-radius: 8px;
            overflow: hidden
        }

        .dropzone .dz-preview .dz-progress .dz-upload {
            background: #333;
            background: linear-gradient(to bottom, #666, #444);
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 0;
            -webkit-transition: width .3s ease-in-out;
            -moz-transition: width .3s ease-in-out;
            -ms-transition: width .3s ease-in-out;
            -o-transition: width .3s ease-in-out;
            transition: width .3s ease-in-out
        }

        .dropzone .dz-preview.dz-error .dz-error-message {
            display: block
        }

        .dropzone .dz-preview.dz-error:hover .dz-error-message {
            opacity: 1;
            pointer-events: auto
        }

        .dropzone .dz-preview .dz-error-message {
            pointer-events: none;
            z-index: 1000;
            position: absolute;
            display: block;
            display: none;
            opacity: 0;
            -webkit-transition: opacity .3s ease;
            -moz-transition: opacity .3s ease;
            -ms-transition: opacity .3s ease;
            -o-transition: opacity .3s ease;
            transition: opacity .3s ease;
            border-radius: 8px;
            font-size: 13px;
            top: 130px;
            left: -10px;
            width: 140px;
            background: #be2626;
            background: linear-gradient(to bottom, #be2626, #a92222);
            padding: .5em 1.2em;
            color: #fff
        }

        .dropzone .dz-preview .dz-error-message:after {
            content: "";
            position: absolute;
            top: -6px;
            left: 64px;
            width: 0;
            height: 0;
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-bottom: 6px solid #be2626
        }
    </style>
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
                title: "Apakah anda yakin?",
                text: "Anda tidak akan dapat mengembalikan ini!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, hapus!",
                cancelButtonText: "Tidak, batalkan!",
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
                                title: "Dihapus!",
                                text: "Data Anda telah dihapus.",
                                icon: "success",
                            }).then(function(result) {
                                if (result.value) {
                                    location.reload();
                                }
                            });
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, ' + exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Dibatalkan",
                        text: "Data anda aman",
                        icon: "error",
                    });
                }
            });
        }

        function swalDeleteCategory(id) {
            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success mb-2',
                    cancelButton: 'btn btn-outline-danger mr-2 mb-2'
                },
                buttonsStyling: false
            });

            swalWithBootstrapButtons.fire({
                title: "Apakah anda yakin?",
                text: "Anda tidak akan dapat mengembalikan ini!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, hapus!",
                cancelButtonText: "Tidak, batalkan!",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ url('sharing/document/destroy-category-parent?id='.$category->id) }}',
                        type: 'post',
                        data: {
                            id: id
                        },
                        success: function(data) {
                            swalWithBootstrapButtons.fire({
                                title: "Dihapus!",
                                text: "Data Anda telah dihapus.",
                                icon: "success",
                            }).then(function(result) {
                                if (result.value) {
                                    window.location.href = '{{ url('sharing/document/index') }}';
                                }
                            });
                        },
                        error: function(exception) {
                            swalWithBootstrapButtons.fire({
                                title: 'Gagal',
                                text: 'Error, ' + exception.statusText,
                                icon: 'error',
                            });
                        }
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    swalWithBootstrapButtons.fire({
                        title: "Dibatalkan",
                        text: "Data anda aman",
                        icon: "error",
                    });
                }
            });
        }
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.5.1/min/dropzone.min.js"></script>
    <script type="text/javascript">
        var uploadedDocumentMap = {};
        file_up_names = new Array;
        var i = 0;
        Dropzone.options.documentDropzone = {
            url: '{{ url('sharing/document/upload?id=' . $category->id) }}',
            // Batas efektif dari Pengaturan -> Batas Upload, sama dengan validasi server.
            maxFilesize: {{ uploadPolicy()->maxKb('sharing') }} / 1024, // MB
            addRemoveLinks: true,
            acceptedFiles: @json(uploadPolicy()->attributes('sharing')['accept']),
            dictFileTooBig: @json('Ukuran file {'.'{filesize}} MB melebihi batas '.\App\Services\Upload\UploadPolicy::formatKb(uploadPolicy()->maxKb('sharing')).'. Silakan perkecil file.'),
            dictInvalidFileType: @json('Format file tidak didukung. Format yang diizinkan: '.implode(', ', uploadPolicy()->extensions('sharing')).'.'),
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            error: function(file, message, xhr) {
                if (xhr && xhr.status === 413) {
                    message = @json(uploadPolicy()->tooLargeMessage('sharing'));
                } else if (message && typeof message === 'object') {
                    message = (message.errors && message.errors.file && message.errors.file[0]) || message.message || 'Upload gagal.';
                } else if (xhr && xhr.status >= 400 && typeof message === 'string' && message.indexOf('<') !== -1) {
                    message = 'Upload gagal (HTTP ' + xhr.status + ').';
                }
                file.previewElement.classList.add('dz-error');
                var nodes = file.previewElement.querySelectorAll('[data-dz-errormessage]');
                for (var n = 0; n < nodes.length; n++) {
                    nodes[n].textContent = message;
                }
                if (window.UploadLimit) {
                    window.UploadLimit.notify(file.name + ': ' + message);
                }
            },
            success: function(file, response) {
                //$('form').append('<input type="hidden" name="document[]" value="' + response.name + '">')
                //uploadedDocumentMap[file.name] = response.name;
                //console.log(response);

                //file_up_names.push(response);

                file_up_names[i] = {
                    "serverFileName": response.id,
                    "fileName": file.name,
                    "fileId": i
                };
                $('.dz-message').show();
                i += 1;
            },
            removedfile: function(file) {
                x = confirm('Do you want to delete?');
                if (!x) return false;
                var rmvFile = "";
                for (var f = 0; f < file_up_names.length; f++) {
                    console.log(file_up_names[f].fileName);
                    console.log(file.name);
                    if (file_up_names[f].fileName == file.name) {
                        rmvFile = file_up_names[f].serverFileName;
                    }
                }

                if (rmvFile) {
                    $.ajax({
                        url: '{{ url('sharing/document/delete_file') }}', //your php file path to remove specified image
                        type: "POST",
                        data: {
                            id: rmvFile,
                            type: 'delete',
                        },
                        success: function(data) {
                            file.previewElement.remove();
                        },
                        error: function(exception) {
                            swal("Gagal", " Gagal memuat, " + exception.statusText + " !!", "error");
                        }
                    });
                }
                //console.log(file);
                //file.previewElement.remove();
                //var name = ''
                //if (typeof file.file_name !== 'undefined') {
                //    name = file.file_name
                //} else {
                //    name = uploadedDocumentMap[file.name]
                //}

                console.log(name);

            },
            init: function() {
                @if (isset($project) && $project->document)
                    var files =
                        {!! json_encode($project->document) !!}
                    for (var i in files) {
                        var file = files[i]
                        this.options.addedfile.call(this, file)
                        file.previewElement.classList.add('dz-complete')
                        $('form').append('<input type="hidden" name="document[]" value="' + file.file_name + '">')
                    }
                @endif
            }
        }
    </script>
@endsection
