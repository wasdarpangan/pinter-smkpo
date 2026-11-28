@extends('layouts.app')

@section('title', 'Status Cache')

@section('content')
<div class="thm-page-header">
    <div>
        <ol class="thm-breadcrumb">
            <li><a href="{{ url('dashboard') }}">Dashboard</a></li>
            <li>Pengaturan</li>
            <li aria-current="page">Status Cache</li>
        </ol>
        <h2 class="thm-page-header__title">Status Cache</h2>
        <p class="thm-page-header__subtitle">Store cache yang dipakai aplikasi dan koneksi Redis untuk OTP, Pengaturan, dan statistik landing page.</p>
    </div>
</div>
<div class="row">@include('layouts.notification')</div>
<div class="thm-form-wrap thm-form-wrap--wide">
    <div class="thm-form">
        <div class="thm-form__section">
            <h3 class="thm-form__title">Status cache</h3>
            <p class="thm-form__desc">Halaman ini tidak menampilkan host, URL, maupun password. Koneksi Redis baru dicek saat tombol "Cek koneksi" ditekan.</p>
            <div id="cache-status-alert" class="alert d-none" role="status" aria-live="polite"></div>
            <div class="table-responsive">
                <table class="table mb-0" id="cache-status-table">
                    <tbody>
                        <tr>
                            <th scope="row" class="font-weight-normal text-muted" style="width: 45%;">Cache aplikasi (<code>CACHE_DRIVER</code>)</th>
                            <td><b id="cache-default">{{ $summary['cache_default'] }}</b></td>
                        </tr>
                        <tr>
                            <th scope="row" class="font-weight-normal text-muted">Redis untuk OTP, Pengaturan &amp; landing</th>
                            <td id="cache-redis-active"><span class="text-muted">Belum dicek. Klik "Cek koneksi".</span></td>
                        </tr>
                        @foreach ($summary['candidates'] as $candidate)
                            <tr>
                                <th scope="row" class="font-weight-normal text-muted">{{ $candidate['label'] }}</th>
                                <td>
                                    <span id="cache-configured-{{ $candidate['name'] }}">{{ $candidate['configured'] ? 'Terkonfigurasi' : 'Tidak terkonfigurasi' }}</span>
                                    <span id="cache-status-{{ $candidate['name'] }}"></span>
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <th scope="row" class="font-weight-normal text-muted">Fallback statistik landing</th>
                            <td>{{ $summary['landing_fallback_store'] }}</td>
                        </tr>
                        <tr>
                            <th scope="row" class="font-weight-normal text-muted">Dicek pada</th>
                            <td id="cache-checked-at"><span class="text-muted">Belum dicek</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="thm-form__actions justify-content-start align-items-center" style="gap: 10px;">
            <button type="button" class="btn btn-primary" id="btn-cache-check"><i class="uil uil-sync" aria-hidden="true"></i> Cek koneksi</button>
            <small class="text-muted">Pengecekan bisa memakan waktu hingga &plusmn;4 detik per Redis yang tidak merespons (&plusmn;8 detik bila Upstash dan Redis lokal sama-sama tidak merespons).</small>
        </div>
    </div>
</div>
@endsection

@section('js')
    <script type="text/javascript">
        (function () {
            var button = document.getElementById('btn-cache-check');
            if (!button) {
                return;
            }
            var buttonHtml = button.innerHTML;
            var alertBox = document.getElementById('cache-status-alert');
            var activeCell = document.getElementById('cache-redis-active');
            var checkedAt = document.getElementById('cache-checked-at');
            var labels = { upstash: 'Upstash', local: 'Redis lokal' };
            var errorLabels = { timeout: 'timeout', auth: 'autentikasi ditolak', refused: 'koneksi ditolak', other: 'lainnya' };

            // Semua teks dari server ditulis lewat textContent, tidak pernah sebagai HTML.
            function el(tag, className, text) {
                var node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function fill(target, nodes) {
                while (target.firstChild) target.removeChild(target.firstChild);
                nodes.forEach(function (node) {
                    target.appendChild(typeof node === 'string' ? document.createTextNode(node) : node);
                });
            }

            function showAlert(tone, message) {
                alertBox.className = 'alert alert-' + tone;
                alertBox.textContent = message;
            }

            function hideAlert() {
                alertBox.className = 'alert d-none';
                alertBox.textContent = '';
            }

            function render(data) {
                var candidates = Array.isArray(data.candidates) ? data.candidates : [];
                var configured = candidates.filter(function (c) { return c.configured; });
                var upstashFailed = candidates.some(function (c) { return c.name === 'upstash' && c.status === 'failed'; });

                if (data.cache_default) {
                    document.getElementById('cache-default').textContent = data.cache_default;
                }

                if (data.redis_active === 'upstash' || data.redis_active === 'local') {
                    var nodes = [el('b', '', labels[data.redis_active]), ' '];
                    nodes.push(data.redis_active === 'local' && upstashFailed
                        ? el('span', 'thm-badge thm-badge--warning', 'fallback')
                        : el('span', 'thm-badge thm-badge--success', 'aktif'));
                    fill(activeCell, nodes);
                    hideAlert();
                } else if (configured.length === 0) {
                    fill(activeCell, [el('b', '', 'Tidak ada'), ' ', el('span', 'thm-badge thm-badge--neutral', 'tidak terkonfigurasi')]);
                    showAlert('info', 'Redis tidak dikonfigurasi. OTP dan Pengaturan memakai database, statistik landing memakai cache file.');
                } else {
                    fill(activeCell, [el('b', '', 'Tidak ada'), ' ', el('span', 'thm-badge thm-badge--danger', 'semua gagal')]);
                    showAlert('warning', 'Semua Redis yang terkonfigurasi gagal merespons. Aplikasi tetap berjalan dengan database/file, tetapi periksa koneksi Redis.');
                }

                candidates.forEach(function (c) {
                    var target = document.getElementById('cache-status-' + c.name);
                    var configuredText = document.getElementById('cache-configured-' + c.name);
                    if (!target) return;
                    if (configuredText) configuredText.textContent = c.configured ? 'Terkonfigurasi' : 'Tidak terkonfigurasi';
                    if (c.status === 'ok') {
                        fill(target, ['· ', el('span', 'text-success', '● OK'), ' ', el('small', 'text-muted', (c.latency_ms !== null ? c.latency_ms : '-') + ' ms')]);
                    } else if (c.status === 'failed') {
                        fill(target, ['· ', el('span', 'text-danger', '● Gagal'), ' ', el('small', 'text-muted', '(' + (errorLabels[c.error_kind] || errorLabels.other) + ')')]);
                    } else if (c.configured) {
                        fill(target, ['· ', el('small', 'text-muted', 'Tidak dicek (Redis sebelumnya sudah merespons)')]);
                    } else {
                        fill(target, []);
                    }
                });

                var when = data.checked_at ? new Date(data.checked_at) : null;
                checkedAt.textContent = when && !isNaN(when.getTime()) ? when.toLocaleString('id-ID') : '-';
            }

            button.addEventListener('click', function () {
                button.disabled = true;
                button.textContent = 'Mengecek…';
                fill(activeCell, [el('span', 'text-muted', 'Mengecek…')]);

                fetch(@json(url('setting/cache/check')), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                }).then(function (response) {
                    if (response.status === 429) {
                        throw new Error('throttled');
                    }
                    if (!response.ok) {
                        throw new Error('failed');
                    }
                    return response.json();
                }).then(render).catch(function (error) {
                    fill(activeCell, [el('span', 'text-muted', 'Belum dicek. Klik "Cek koneksi".')]);
                    showAlert('warning', error && error.message === 'throttled'
                        ? 'Terlalu sering, coba lagi sebentar.'
                        : 'Pengecekan tidak dapat dijalankan. Muat ulang halaman lalu coba lagi.');
                }).then(function () {
                    button.disabled = false;
                    button.innerHTML = buttonHtml;
                });
            });
        })();
    </script>
@endsection
