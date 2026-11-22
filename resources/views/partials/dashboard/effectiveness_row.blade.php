{{--
    One row of the "Efektivitas pembelajaran" table (admin dashboard).
    $no: row number, $title: course title, $participants: "Peserta terdaftar"
    column (countCourseUser(): every enrolment not deleted, any status; not M below),
    $effectiveness: learningEffectiveness() of the course; its total is M in
    "dari N dari M peserta" (finished participants only).
    A missing value is null and is shown as text, never as 0.
    Visible "pre-test"/"post-test" use a non-breaking hyphen (&#8209;) so they never
    wrap mid-word; aria-label keeps the plain hyphen for screen readers.
--}}
@php
    $total = $effectiveness['total'];
    $paired = $effectiveness['paired'];
    $pre = $effectiveness['avg_pre'] === null ? null : ceil($effectiveness['avg_pre']);
    $post = $effectiveness['avg_post'] === null ? null : ceil($effectiveness['avg_post']);
    $enhancement = $effectiveness['enhancement'] === null ? null : ceil($effectiveness['enhancement']);
    // ceil() of a small drop (-0.4) is -0.0: compare the rounded value so "Turun 0 poin" never shows.
    $direction = $enhancement === null ? null : ($enhancement > 0 ? 'up' : ($enhancement < 0 ? 'down' : 'flat'));
    $scores = [
        ['label' => 'Pre', 'name' => 'pre-test', 'value' => $pre, 'class' => 'dsb-score__bar--pre'],
        ['label' => 'Post', 'name' => 'post-test', 'value' => $post, 'class' => 'dsb-score__bar--post'],
    ];
    // Score bar width in percent, clamped so a bar can never overflow its track.
    $barWidth = fn ($value) => max(0, min(100, (float) $value));
@endphp
<tr>
    <td class="dsb-table__no">{{ $no }}</td>
    <td class="dsb-table__title">{{ $title }}</td>
    <td class="dsb-table__num" data-label="Peserta terdaftar">{{ number_format((int) $participants, 0, ',', '.') }}</td>
    <td class="dsb-table__score" data-label="Nilai rata-rata">
        @if ($total === 0)
            <span class="dsb-muted">Belum ada peserta yang selesai</span>
        @elseif ($pre === null && $post === null)
            <span class="dsb-muted">Belum ada nilai pre&#8209;test maupun post&#8209;test</span>
        @else
            @foreach ($scores as $score)
                <div class="dsb-score">
                    <span class="dsb-score__label">{{ $score['label'] }}</span>
                    @if ($score['value'] === null)
                        <span class="dsb-score__track" role="img" aria-label="Rata-rata {{ $score['name'] }} belum ada nilai"></span>
                        <span class="dsb-score__value dsb-score__value--none" aria-hidden="true">–</span>
                        <span class="dsb-score__note">belum ada nilai</span>
                    @else
                        <span class="dsb-score__track" role="img" aria-label="Rata-rata {{ $score['name'] }} {{ $score['value'] }}"><span class="dsb-score__bar {{ $score['class'] }}" style="width: {{ $barWidth($score['value']) }}%"></span></span>
                        <span class="dsb-score__value">{{ $score['value'] }}</span>
                    @endif
                </div>
            @endforeach
        @endif
    </td>
    <td data-label="Peningkatan">
        @if ($total === 0)
            <span class="dsb-muted">-</span>
        @else
            <div class="dsb-enhance">
                @if ($direction === null)
                    <span class="dsb-trend dsb-trend--none"><i class="uil uil-info-circle" aria-hidden="true"></i> Belum dapat dihitung</span>
                    @if ($pre === null && $post === null)
                        <span class="dsb-enhance__note">Belum ada nilai</span>
                    @else
                        <span class="dsb-enhance__note">Belum ada peserta dengan nilai pre&#8209;test dan post&#8209;test</span>
                    @endif
                @else
                    @if ($direction === 'flat')
                        <span class="dsb-trend dsb-trend--flat"><i class="uil uil-arrows-h" aria-hidden="true"></i> Tetap</span>
                    @elseif ($direction === 'up')
                        <span class="dsb-trend dsb-trend--up"><i class="uil uil-arrow-up" aria-hidden="true"></i> Naik {{ $enhancement }} poin</span>
                    @else
                        <span class="dsb-trend dsb-trend--down"><i class="uil uil-arrow-down" aria-hidden="true"></i> Turun {{ abs($enhancement) }} poin</span>
                    @endif
                    @if ($paired < $total)
                        <span class="dsb-enhance__note">dari {{ $paired }} dari {{ $total }} peserta</span>
                    @endif
                @endif
            </div>
        @endif
    </td>
</tr>
