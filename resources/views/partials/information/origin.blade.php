@if ($item->parent)
    <span class="inf-origin"><i class="uil uil-folder" aria-hidden="true"></i> <a href="{{ route('viewSmkpo', $item->parent->id) }}" title="Buka folder {{ $item->parent->title }}">{{ $item->parent->title }}</a></span>
@endif
