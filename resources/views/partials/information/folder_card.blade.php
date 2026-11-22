<a href="{{ route('viewSmkpo', $item->id) }}" class="inf-folder">
    <span class="inf-folder__icon" aria-hidden="true"><i class="uil uil-folder"></i></span>
    <span class="inf-folder__body">
        <span class="inf-folder__title" title="{{ $item->title }}">{{ $item->title }}</span>
        <span class="inf-meta">
            {{ number_format($item->documentCount, 0, ',', '.') }} dokumen
            @if ($item->dateLabel() !== '')
                &middot; diperbarui {{ $item->dateLabel() }}
            @endif
        </span>
        @if ($showOrigin && $item->parent)
            <span class="inf-meta inf-meta--origin"><i class="uil uil-folder" aria-hidden="true"></i> di {{ $item->parent->title }}</span>
        @endif
    </span>
</a>
