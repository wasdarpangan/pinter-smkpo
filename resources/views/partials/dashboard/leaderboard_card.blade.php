{{-- "Peserta terbaik" card (participant and admin dashboard). Needs $data['best_people_now'|'best_people_weekly'|'best_people_month']. --}}
<section class="dsb-card mt-4" aria-labelledby="dsb-rank-title">
    <h3 class="dsb-section__title" id="dsb-rank-title">Peserta terbaik</h3>
    <ul class="nav dsb-segment" id="dsb-rank-tab" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link active" id="dsb-rank-today-tab" data-toggle="pill" href="#dsb-rank-today" role="tab" aria-controls="dsb-rank-today" aria-selected="true">Hari ini</a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="dsb-rank-week-tab" data-toggle="pill" href="#dsb-rank-week" role="tab" aria-controls="dsb-rank-week" aria-selected="false">Minggu ini</a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="dsb-rank-month-tab" data-toggle="pill" href="#dsb-rank-month" role="tab" aria-controls="dsb-rank-month" aria-selected="false">Bulan ini</a>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="dsb-rank-today" role="tabpanel" aria-labelledby="dsb-rank-today-tab">
            @include('partials.dashboard.leaderboard', ['items' => $data['best_people_now'], 'empty' => 'Belum ada peserta yang menyelesaikan pembelajaran hari ini.'])
        </div>
        <div class="tab-pane fade" id="dsb-rank-week" role="tabpanel" aria-labelledby="dsb-rank-week-tab">
            @include('partials.dashboard.leaderboard', ['items' => $data['best_people_weekly'], 'empty' => 'Belum ada peserta yang menyelesaikan pembelajaran minggu ini.'])
        </div>
        <div class="tab-pane fade" id="dsb-rank-month" role="tabpanel" aria-labelledby="dsb-rank-month-tab">
            @include('partials.dashboard.leaderboard', ['items' => $data['best_people_month'], 'empty' => 'Belum ada peserta yang menyelesaikan pembelajaran bulan ini.'])
        </div>
    </div>
    <p class="dsb-note">Peringkat berdasarkan nilai post-test peserta yang sudah mengisi feedback. Hari ini: feedback kurang dari 24 jam lalu. Minggu ini: feedback kurang dari 8 hari lalu. Bulan ini: feedback sejak tanggal 1 bulan ini.</p>
</section>
