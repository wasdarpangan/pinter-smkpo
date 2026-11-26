@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li aria-current="page">Pengguna</li>
        </ol>
        <h2 class="thm-page-header__title">Manajemen Pengguna</h2>
        <p class="thm-page-header__subtitle">Kelola akun pengguna aplikasi {{ config('app.name') }}, verifikasi pendaftaran, dan status akun.</p>
    </div>
    <div class="thm-page-header__actions">
        <a href="{{ url('management/user/export') }}" class="btn btn-secondary"><i class="uil uil-file-export" aria-hidden="true"></i> Export</a>
        <a href="{{ url('management/user/create') }}" class="btn btn-primary"><i class="uil uil-plus" aria-hidden="true"></i> Tambah Pengguna</a>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="name">Nama</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari nama" name="name" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="email">Email</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" placeholder="Cari email" name="email" id="email" value="{{ $param['email'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="nik">NIK</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="NIK" name="nik" id="nik" value="{{ $param['nik'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="phone_number">No WA</label>
            <input class="form-control" autocomplete="off" type="text" placeholder="No WA" name="phone_number" id="phone_number" value="{{ $param['phone_number'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="type">Pendaftaran</label>
            {{ html()->select('type', $list['type_regis'], $param['type'])->attributes(['class' => 'custom-select', 'id' => 'type']) }}
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="role">Peran</label>
            {{ html()->select('role', $list['role'], $param['role'])->attributes(['class' => 'custom-select', 'id' => 'role']) }}
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="status">Status</label>
            {{ html()->select('status', $list['status'], $param['status'])->attributes(['class' => 'custom-select', 'id' => 'status']) }}
        </div>
    </div>
    <div class="table-responsive">
        @if ($users->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-users-alt thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Tidak ada pengguna</p>
                <p class="thm-empty__text">Tidak ada pengguna yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Pengguna</th>
                        <th>NIK</th>
                        <th>No WA</th>
                        <th>Pendaftaran</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Sertifikat</th>
                        <th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $key => $user)
                        @php($tone = ['Aktif' => 'success', 'Pengajuan' => 'warning', 'Ditolak' => 'danger'][$user->status] ?? 'neutral')
                        @php($initials = collect(preg_split('/\s+/', trim((string) $user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $users->firstItem() + $key }}</td>
                            <td data-label="Pengguna">
                                <div class="thm-cell-main">
                                    <span class="thm-cell-main__avatar" aria-hidden="true">{{ $initials ?: '?' }}</span>
                                    <span class="thm-cell-main__text">
                                        <span class="thm-cell-main__title">{{ $user->name }}</span>
                                        <span class="thm-cell-main__sub">{{ $user->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="NIK">{{ $user->nik }}</td>
                            <td data-label="No WA">{{ $user->phone_number }}</td>
                            <td data-label="Pendaftaran">{{ $user->type }}</td>
                            <td data-label="Peran">{{ $user->role }}</td>
                            <td data-label="Status">@if ($user->status)<span class="thm-badge thm-badge--{{ $tone }}">{{ $user->status }}</span>@endif</td>
                            @php($certCount = (int) ($user->certificates_count ?? 0))
                            @php($canViewCerts = \App\Support\UserRolePolicy::canEdit(session('role'), session('id'), $user))
                            <td data-label="Sertifikat" class="text-nowrap">
                                @if ($certCount > 0 && $canViewCerts)
                                    <a href="javascript:void(0);" onclick="openModal('{{ url('management/user/certificates?id='.$user->id) }}')">{{ $certCount }} sertifikat</a>
                                @else
                                    {{ $certCount }}
                                @endif
                            </td>
                            <td class="text-right" data-label="Aksi">
                                <div class="dropdown">
                                    <button type="button" class="thm-row-menu" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false" aria-label="Aksi untuk {{ $user->name }}">
                                        <i class="uil uil-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @php($canManage = \App\Support\UserRolePolicy::canManage(session('role'), $user))
                                        @php($isDeleted = $user->status === \App\Support\UserRolePolicy::STATUS_DELETED)
                                        @if ($user->status == 'Pengajuan' && $canManage)
                                            <a class="dropdown-item" href="{{ url('management/user/form_verification?id='.$user->id) }}">Verifikasi</a>
                                        @endif
                                        @if (!$isDeleted && \App\Support\UserRolePolicy::canEdit(session('role'), session('id'), $user))
                                            <a class="dropdown-item" href="{{ url('management/user/edit?id='.$user->id) }}">Ubah</a>
                                        @endif
                                        <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('management/user/detail?id='.$user->id) }}')">Detail</a>
                                        @if ($canViewCerts)
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="openModal('{{ url('management/user/certificates?id='.$user->id) }}')">Sertifikat</a>
                                        @endif
                                        @if (\App\Support\UserRolePolicy::canImpersonate(session('id'), $user))
                                            <a class="dropdown-item" href="javascript:void(0);" onclick="loginAss('{{ getEncryptId($user->id) }}')">Login Pengguna</a>
                                        @endif
                                        @if (!$isDeleted && $canManage && !\App\Support\UserRolePolicy::isSelf(session('id'), $user))
                                            @if ($user->deleted_at)
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="swalActive('{{ getEncryptId($user->id) }}')">Aktifkan</a>
                                            @elseif (\App\Support\UserRolePolicy::canDeactivate(session('role'), session('id'), $user))
                                                <a class="dropdown-item" href="javascript:void(0);" onclick="swalInactive('{{ getEncryptId($user->id) }}')">Non Aktifkan</a>
                                            @endif
                                        @endif
                                        @if (\App\Support\UserRolePolicy::canDelete(session('role'), session('id'), $user))
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item thm-danger" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($user->id) }}')">Hapus</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $users, 'noun' => 'pengguna', 'limits' => $list['limit'], 'limit' => $param['limit'], 'limitOnchange' => false])
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.min.css">
    <style>
        .table-responsive { 
            position: relative; 
        }
        
        #table-loading { 
            position: absolute;
            inset: 0; 
            background: rgba(255,255,255,0.7);
            z-index: 10;
            display: none;
            align-items: center;
            justify-content: center;
        }

        #table-loading.active {
            display: flex;
        }

        .loading-box {
            text-align: center;
        }
        
        .loading-spinner {
            width: 36px;
            height: 36px;
            border: 4px solid #ddd;
            border-top-color: #3c8dbc;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 8px;
        }

        .loading-text {
            font-weight: 600;
            color: #333;
            font-size: 13px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.19/dist/sweetalert2.all.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            var $tableWrap = $('.table-responsive');
            if ($tableWrap.find('#table-loading').length === 0) {
                $tableWrap.append('<div id="table-loading"><div class="loading-box"><div class="loading-spinner"></div><div class="loading-text">Processing...</div></div></div>');
            }

            function showTableLoading() { $('#table-loading').addClass('active'); }
            function hideTableLoading() { $('#table-loading').removeClass('active'); }

            window.updateFilter = function() {
                var email        = encodeURIComponent($('#email').val() || '');
                var name         = encodeURIComponent($('#name').val() || '');
                var phone_number = encodeURIComponent($('#phone_number').val() || '');
                var type         = encodeURIComponent($('#type').val() || '');
                var role         = encodeURIComponent($('#role').val() || '');
                var status       = encodeURIComponent($('#status').val() || '');
                var limit        = encodeURIComponent($('#limit').val() || '');
                var nik          = encodeURIComponent($('#nik').val() || '');

                showTableLoading();
                setTimeout(function(){
                    location.href = '?email='+encodeURIComponent(email)+'&name='+encodeURIComponent(name)+'&nik='+encodeURIComponent(nik)+'&phone_number='+encodeURIComponent(phone_number)+'&type='+encodeURIComponent(type)+'&role='+encodeURIComponent(role)+'&status='+encodeURIComponent(status)+'&limit='+encodeURIComponent(limit);
                }, 60);
            }

            function debounce(fn, delay) {
                var t;
                return function() {
                    var context = this, args = arguments;
                    clearTimeout(t);
                    t = setTimeout(function(){ fn.apply(context, args); }, delay);
                };
            }

            var debouncedUpdate = debounce(function(){ window.updateFilter(); }, 400);
            $('#email, #name, #nik, #phone_number').on('input', debouncedUpdate);
            $('#type, #role, #status, #limit').on('change', function(){ window.updateFilter(); });

            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success mb-2',
                    cancelButton: 'btn btn-outline-danger mr-2 mb-2'
                },
                buttonsStyling: false
            });

            window.swalInactive = function(id) {
                swalWithBootstrapButtons.fire({
                    title: 'Apakah anda yakin?',
                    text: "Anda tidak akan dapat mengembalikan ini!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, nonaktifkan!',
                    cancelButtonText: 'Tidak, batalkan!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '{{ url('management/user/inactive') }}',
                            type: 'post',
                            data: { id: id },
                            beforeSend: showTableLoading,
                            complete: hideTableLoading,
                            success: function(data) {
                                swalWithBootstrapButtons.fire({
                                    title: "Dinonaktifkan!",
                                    text: "Data anda telah dinonaktifkan.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) { location.reload(); }
                                });
                            }, 
                            error: function(exception) {
                                swalWithBootstrapButtons.fire({
                                    title: 'Gagal',
                                    text: (exception.responseJSON && exception.responseJSON.message) ? exception.responseJSON.message : 'Error, '+exception.statusText,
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

            window.swalActive = function(id) {
                swalWithBootstrapButtons.fire({
                    title: "Apakah anda yakin?",
                    text: "Anda tidak akan dapat mengembalikan ini!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Ya, aktifkan!",
                    cancelButtonText: "Tidak, batalkan!",
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '{{ url('management/user/active') }}',
                            type: 'post',
                            data: { id: id },
                            beforeSend: showTableLoading,
                            complete: hideTableLoading,
                            success: function(data) {
                                swalWithBootstrapButtons.fire({
                                    title: "Diaktifkan!",
                                    text: "Data anda telah diaktifkan.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) { location.reload(); }
                                });
                            }, 
                            error: function(exception) {
                                swalWithBootstrapButtons.fire({
                                    title: 'Gagal',
                                    text: (exception.responseJSON && exception.responseJSON.message) ? exception.responseJSON.message : 'Error, '+exception.statusText,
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

            window.swalDelete = function(id) {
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
                            url: '{{ url('management/user/delete') }}',
                            type: 'post',
                            data: { id: id },
                            beforeSend: showTableLoading,
                            complete: hideTableLoading,
                            success: function(data) {
                                swalWithBootstrapButtons.fire({
                                    title: "Dihapus!",
                                    text: "Data anda telah dihapus.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) { location.reload(); }
                                });
                            }, 
                            error: function(exception) {
                                swalWithBootstrapButtons.fire({
                                    title: 'Gagal',
                                    text: (exception.responseJSON && exception.responseJSON.message) ? exception.responseJSON.message : 'Error, '+exception.statusText,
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

            window.loginAss = function(id) {
                swalWithBootstrapButtons.fire({
                    title: 'Apakah anda yakin?',
                    text: "Login to this account!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Login!',
                    cancelButtonText: 'Tidak, batalkan!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '{{ url('management/user/loginAss') }}',
                            type: 'post',
                            data: { id: id },
                            beforeSend: showTableLoading,
                            complete: hideTableLoading,
                            success: function(data) {
                                swalWithBootstrapButtons.fire({
                                    title: "Login!",
                                    text: "Your login has been success.",
                                    icon: "success",
                                }).then(function (result) {
                                    if (result.value) { location.reload(); }
                                });
                            }, 
                            error: function(exception) {
                                swalWithBootstrapButtons.fire({
                                    title: 'Gagal',
                                    text: (exception.responseJSON && exception.responseJSON.message) ? exception.responseJSON.message : 'Error, '+exception.statusText,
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
        });
    </script>
@endsection
