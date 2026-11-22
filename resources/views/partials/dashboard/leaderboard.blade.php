{{-- Top participants list. $items: CourseUser rows already in leaderboard order (scored rows first, highest score first; top 5). --}}
@if ($items->isEmpty())
    <div class="dsb-empty dsb-empty--compact">
        <i class="uil uil-trophy" aria-hidden="true"></i>
        <p>{{ $empty }}</p>
    </div>
@else
    <ol class="dsb-rank">
        @foreach ($items as $key => $item)
            <li class="dsb-rank__item">
                <span class="dsb-rank__no {{ $key < 3 ? 'dsb-rank__no--'.($key + 1) : '' }}">{{ $key + 1 }}</span>
                @if ($item->user)
                    <img class="dsb-rank__avatar" src="{{ getProfilePhotoPath($item->user) }}" alt="" loading="lazy">
                @else
                    {{-- getProfilePhotoPath(null) falls back to the logged-in user's photo; use a neutral placeholder. --}}
                    <span class="dsb-rank__avatar dsb-rank__avatar--empty" aria-hidden="true"><i class="uil uil-user"></i></span>
                @endif
                <div class="dsb-rank__body">
                    <div class="dsb-rank__name">{{ $item->user?->name ?? '-' }}</div>
                    <div class="dsb-rank__meta">{{ $item->course?->title }}</div>
                    @if ($item->feedback_at)
                        {{-- When the feedback was given (the time the tabs filter on). --}}
                        <div class="dsb-rank__meta dsb-rank__time">
                            <i class="uil uil-clock" aria-hidden="true"></i>
                            <time datetime="{{ \Carbon\Carbon::parse($item->feedback_at)->format('Y-m-d\TH:i:sP') }}" title="Feedback {{ IndonesianDateTime((string) $item->feedback_at) }} WIB">{{ shortRelativeTime($item->feedback_at) }}</time>
                        </div>
                    @endif
                </div>
                <span class="dsb-rank__score" title="Nilai post-test">
                    {{ is_null($item->score_post) ? '-' : rtrim(rtrim(number_format((float) $item->score_post, 2, ',', '.'), '0'), ',') }}
                </span>
            </li>
        @endforeach
    </ol>
@endif
