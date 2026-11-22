{{-- Compact page links for modules.general.pagination_table. --}}
<nav aria-label="Navigasi halaman">
    <ul class="pagination pagination-sm">
        @if ($paginator->onFirstPage())
            <li class="page-item disabled"><span class="page-link" aria-hidden="true">&lsaquo;</span></li>
        @else
            <li class="page-item"><a href="{{ $paginator->previousPageUrl() }}" class="page-link" rel="prev" aria-label="Sebelumnya">&lsaquo;</a></li>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                    @else
                        <li class="page-item"><a href="{{ $url }}" class="page-link">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <li class="page-item"><a href="{{ $paginator->nextPageUrl() }}" class="page-link" rel="next" aria-label="Berikutnya">&rsaquo;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link" aria-hidden="true">&rsaquo;</span></li>
        @endif
    </ul>
</nav>
