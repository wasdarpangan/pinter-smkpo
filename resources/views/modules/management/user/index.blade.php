@extends('layouts.app')

@section('title', 'Daftar Pengguna')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-users-alt"></i> Daftar Pengguna</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-users-alt"></i>
                <h1>Pengguna Aplikasi {{ config('app.name') }}</h1>
            </div>
            <div class="card_dash_right1">
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('management/user/create') }}';">Tambah Pengguna</button>
                <button class="create_btn_dash" onclick="window.location.href = '{{ url('management/user/export') }}';">Export</button>
            </div>
        </div>
    </div>
</div>
<div class="row mt-30">
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">            
            <div class="statement_content">
                <div class="col-md-6 mb-2 form-inline">
                    <label class="my-1 mr-2">Tampilkan Data</label>
                    <select class="custom-select my-1 mr-sm-2" id="limit" onchange="updateFilter()">
                        @foreach ($list['limit'] as $limit_val)
                            <option value="{{ $limit_val }}" {{ ($limit_val == $param['limit']) ? 'selected' : '' }}>{{ $limit_val }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="table-responsive" style="border: none">
                    <table class="table table-bordered ucp-table earning__table">
                        <thead>
                            <tr>
                                <th class="text-center align-middle" rowspan="2">No</th>
                                <th class="text-left align-middle">Email</th>
                                <th class="text-left align-middle">Nama</th>
                                <th class="text-left align-middle">NIK</th>
                                <th class="text-left align-middle">No WA</th>
                                <th class="text-left align-middle">Pendaftaran</th>
                                <th class="text-left align-middle">Peran</th>
                                <th class="text-left align-middle">Status</th>
                                <th class="text-center align-middle" rowspan="2">Aksi</th>
                            </tr>
                            <tr>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh1">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Email" name="email" id="email" value="{{ $param['email'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="Nama" name="name" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="NIK" name="nik" id="nik" value="{{ $param['nik'] }}" onchange="updateFilter()">															
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" placeholder="No WA" name="phone_number" id="phone_number" value="{{ $param['phone_number'] }}" onchange="updateFilter()">                                                          
                                    </div>
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui search focus">
                                        <div class="ui hj145 dropdown prompt srch_explore selection" style="width:100%">
                                            {{ html()->select('type', $list['type_regis'], $param['type'])->attributes(['class' => 'prompt srch_explore', 'id' => 'type', 'onchange' => 'updateFilter()']) }}                                            
                                            <i class="dropdown icon"></i>
                                            <div class="default text">Semua</div>
                                            <div class="menu" tabindex="-1">
                                                @foreach ($list['type_regis'] as $key => $item)
                                                    <div class="item" data-value="{{$key}}">{{$item}}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>                                    
                                </th>
                                
                                <th class="text-center align-middle">
                                    <div class="ui search focus">
                                        <div class="ui hj145 dropdown prompt srch_explore">
                                            {{ html()->select('role', $list['role'], $param['role'])->attributes(['class' => 'prompt srch_explore', 'id' => 'role', 'onchange' => 'updateFilter()']) }}                                            
                                            <i class="dropdown icon"></i>
                                            <div class="default text">Semua</div>
                                            <div class="menu" tabindex="-1">
                                                @foreach ($list['role'] as $key => $item)
                                                    <div class="item" data-value="{{$key}}">{{$item}}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>                                    
                                </th>
                                <th class="text-center align-middle">
                                    <div class="ui search focus">
                                        <div class="ui hj145 dropdown prompt srch_explore">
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
                            @forelse ($users as $key => $user)
                                <tr>
                                    <td class="text-center align-middle">{{ $users->firstItem() + $key }}</td>
                                    <td class="text-left align-middle">{{ $user->email }}</td>
                                    <td class="text-left align-middle">{{ $user->name }}</td>
                                    <td class="text-left align-middle">{{ $user->nik }}</td>
                                    <td class="text-left align-middle">{{ $user->phone_number }}</td>
                                    <td class="text-left align-middle">{{ $user->type }}</td>
                                    <td class="text-left align-middle">{{ $user->role }}</td>
                                    <td class="text-left align-middle">{{ $user->status }}</td>
                                    <td class="text-center align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                Opsi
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
                                                    <a class="dropdown-item" href="javascript:void(0);" onclick="swalDelete('{{ getEncryptId($user->id) }}')">Hapus</a>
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

                {{ $users->appends(request()->query())->links('modules.management.user.pagination') }}
            </div>
        </div>
    </div>            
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
