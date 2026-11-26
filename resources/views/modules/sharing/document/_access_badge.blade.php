{{-- Effective access: Private when the entry or any folder above it is Private. --}}
@if (!$private)
    <span class="thm-badge thm-badge--info">Public</span>
@elseif ($item->category == 1)
    <span class="thm-badge thm-badge--neutral" title="Mengikuti folder induk yang Private">&#128274; Private</span>
    <span class="d-block small text-muted">mengikuti folder induk</span>
@else
    <span class="thm-badge thm-badge--neutral">&#128274; Private</span>
@endif
