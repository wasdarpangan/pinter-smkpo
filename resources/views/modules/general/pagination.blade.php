@if ($paginator->hasPages())
    <div class="card card-body text-center mt-3">
        <ul class="pagination pagination-separated align-self-center mb-3">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled"><a href="#" class="page-link">&larr; &nbsp; Sebelumnya</a></li>
            @else
                <li class="page-item"><a href="{{ $paginator->previousPageUrl() }}" class="page-link">&larr; &nbsp; Sebelumnya</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled"><a href="#" class="page-link">{{ $element }}</a></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active"><a href="#" class="page-link">{{ $page }}</a></li>
                        @else
                            <li class="page-item"><a href="{{ $url }}" class="page-link">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item"><a href="{{ $paginator->nextPageUrl() }}" class="page-link">Berikutnya &nbsp; &rarr;</a></li>
            @else
                <li class="page-item disabled"><a href="#" class="page-link">Berikutnya &nbsp; &rarr;</a></li>
            @endif
        </ul>
        <p class="m-0 p-0 text-muted">Menampilkan {{ $paginator->firstItem() }} hingga {{ $paginator->lastItem() }} dari {{ $paginator->total() }} entri</p>
    </div>
@endif
