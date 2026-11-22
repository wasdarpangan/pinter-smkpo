@extends('layouts.app')

@section('title', 'Log Aktifitas')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li aria-current="page">Logs</li>
        </ol>
        <h2 class="thm-page-header__title">Log Aktifitas</h2>
        <p class="thm-page-header__subtitle">Riwayat aktivitas pengguna aplikasi {{ config('app.name') }}. Baris paling atas menunjukkan aktivitas yang paling baru tercatat.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-card p-0 thm-table-card thm-table-card--admin">
    <div class="thm-toolbar">
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="name">Nama</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" maxlength="100" placeholder="Cari nama" id="name" value="{{ $param['name'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="subject">Deskripsi</label>
            <div class="thm-search">
                <i class="uil uil-search" aria-hidden="true"></i>
                <input class="form-control" autocomplete="off" type="text" maxlength="100" placeholder="Cari deskripsi" id="subject" value="{{ $param['subject'] }}" onchange="updateFilter()">
            </div>
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="url">Url</label>
            <input class="form-control" autocomplete="off" type="text" maxlength="100" placeholder="Url" id="url" value="{{ $param['url'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="date_from">Dari tanggal</label>
            <input class="form-control" type="date" id="date_from" title="Dari tanggal" value="{{ $param['date_from'] }}" onchange="updateFilter()">
        </div>
        <div class="thm-toolbar__field">
            <label class="thm-toolbar__label" for="date_to">Sampai tanggal</label>
            <input class="form-control" type="date" id="date_to" title="Sampai tanggal" value="{{ $param['date_to'] }}" onchange="updateFilter()">
        </div>
    </div>
    <div class="table-responsive">
        @if ($users->isEmpty())
            <div class="thm-empty">
                <i class="uil uil-user-check thm-empty__icon" aria-hidden="true"></i>
                <p class="thm-empty__title">Tidak ada log aktifitas</p>
                <p class="thm-empty__text">Tidak ada aktivitas yang sesuai dengan filter.</p>
            </div>
        @else
            <table class="table ucp-table mb-0 thm-stack-table">
                <thead>
                    <tr>
                        <th class="text-center">No</th>
                        <th>Nama</th>
                        <th>Deskripsi</th>
                        <th>Url</th>
                        <th>Tgl ↓</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $key => $user)
                        @php($isLatestRecord = $users->currentPage() === 1 && $key === 0)
                        <tr>
                            <td class="text-center thm-stack-table__hide">{{ $users->firstItem() + $key }}</td>
                            <td data-label="Nama">
                                <span class="thm-cell-main__text">
                                @if (!empty($user->admin_id))
                                    {{ $user->admin->name ?? $user->admin_id }} <small class="text-muted">sebagai</small> {{ $user->user->name ?? $user->user_id }}
                                @else
                                    {{ !empty($user->user->name) ? $user->user->name : (\Illuminate\Support\Str::contains($user->subject, 'Permintaan OTP reset password') ? 'User' : '') }}
                                @endif
                                </span>
                            </td>
                            <td data-label="Deskripsi">
                                <span class="thm-cell-main__text">
                                    @if ($isLatestRecord)
                                        <span class="thm-badge thm-badge--success mr-2">Terbaru</span>
                                    @endif
                                    {{ $user->subject }}
                                </span>
                            </td>
                            <td class="thm-cell-wrap" data-label="Url"><span class="thm-cell-main__text">{{ $user->url }}</span></td>
                            <td class="text-nowrap" data-label="Tanggal">
                                <span>
                                    <span class="d-block">{{ $user->created_at->format('d M Y H:i:s') }}</span>
                                    <small class="text-muted">{{ $user->created_at->diffForHumans() }}</small>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    @include('modules.general.pagination_table', ['paginator' => $users, 'noun' => 'aktivitas', 'limits' => $list['limit'], 'limit' => $param['limit']])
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
