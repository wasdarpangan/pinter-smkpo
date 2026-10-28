@extends('layouts.app')

@section('title', 'Log Aktifitas')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-user-check"></i> Daftar Log Aktifitas</h2>
    </div>
    <div class="col-md-12">
        <div class="card_dash1">
            <div class="card_dash_left1">
                <i class="uil uil-user-check"></i>
                <h1>Log Aktifitas {{ config('app.name') }}</h1>
            </div>
        </div>
    </div>
</div>
<div class="row mt-30">
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">            
            <div class="statement_content">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
                    <div class="mb-2 mb-md-0">
                        <div class="font-weight-bold text-dark">Urutan data terbaru</div>
                        <small class="text-muted">Baris paling atas menunjukkan aktivitas yang paling baru tercatat.</small>
                    </div>
                    <div class="form-inline">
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
                                <th class="text-left align-middle">Nama</th>
                                <th class="text-left align-middle">Deskripsi</th>
                                <th class="text-left align-middle">Url</th>
                                <th class="text-left align-middle">Tgl ↓</th>
                            </tr>
                            <tr>
                                <th class="text-left align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" maxlength="100" placeholder="Nama" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                                <th class="text-left align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" maxlength="100" placeholder="Deskripsi" id="subject" value="{{ $param['subject'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                                <th class="text-left align-middle">
                                    <div class="ui left icon input swdh19">
                                        <input class="prompt srch_explore" autocomplete="off" type="text" maxlength="100" placeholder="Url" id="url" value="{{ $param['url'] }}" onchange="updateFilter()">
                                    </div>
                                </th>
                                <th class="text-left align-middle">
                                    <input class="form-control form-control-sm mb-1" type="date" id="date_from" title="Dari tanggal" value="{{ $param['date_from'] }}" onchange="updateFilter()">
                                    <input class="form-control form-control-sm" type="date" id="date_to" title="Sampai tanggal" value="{{ $param['date_to'] }}" onchange="updateFilter()">
                                </th>
                            </tr>
                        </thead>
                        <tbody>                            
                            @forelse ($users as $key => $user)
                                @php($isLatestRecord = $users->currentPage() === 1 && $key === 0)
                                <tr>
                                    <td class="text-center align-middle">{{ $users->firstItem() + $key }}</td>
                                    <td class="text-left align-middle">
                                        @if (!empty($user->admin_id))
                                            {{ $user->admin->name ?? $user->admin_id }} <small class="text-muted">sebagai</small> {{ $user->user->name ?? $user->user_id }}
                                        @else
                                            {{ !empty($user->user->name) ? $user->user->name : (\Illuminate\Support\Str::contains($user->subject, 'Permintaan OTP reset password') ? 'User' : '') }}
                                        @endif
                                    </td>
                                    <td class="text-left align-middle">
                                        @if ($isLatestRecord)
                                            <span class="badge badge-success mr-2">Terbaru</span>
                                        @endif
                                        {{ $user->subject }}
                                    </td>
                                    <td class="text-left align-middle">{{ $user->url }}</td>
                                    <td class="text-left align-middle">
                                        <div>{{ $user->created_at->format('d M Y H:i:s') }}</div>
                                        <small class="text-muted">{{ $user->created_at->diffForHumans() }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted" colspan="5">- Data tidak tersedia -</td>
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

@endsection

@section('js')
    <script type="text/javascript">
        function updateFilter() {
            var limit = $('#limit').val();
            var name = $('#name').val();
            var subject = $('#subject').val();
            var url = $('#url').val();
            var date_from = $('#date_from').val();
            var date_to = $('#date_to').val();
            location.href = '?name='+encodeURIComponent(name)+'&subject='+encodeURIComponent(subject)+'&url='+encodeURIComponent(url)+'&date_from='+encodeURIComponent(date_from)+'&date_to='+encodeURIComponent(date_to)+'&limit='+encodeURIComponent(limit);
        }
    </script>
@endsection
