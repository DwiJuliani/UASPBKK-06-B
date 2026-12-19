@if ($paginator->hasPages())
    @php
        $start = max(1, $paginator->currentPage() - 2);
        $end = min($paginator->lastPage(), $paginator->currentPage() + 2);
    @endphp
    <div class="pagination-wrap">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</span>
        <nav class="pagination" aria-label="Navigasi halaman">
            @if ($paginator->onFirstPage())
                <span class="page-btn disabled">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="page-btn" rel="prev">&lsaquo;</a>
            @endif

            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}" class="page-btn">1</a>
                @if ($start > 2)<span class="page-dots">&hellip;</span>@endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                <a href="{{ $paginator->url($page) }}"
                   class="page-btn {{ $page === $paginator->currentPage() ? 'active' : '' }}"
                   @if ($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
            @endfor

            @if ($end < $paginator->lastPage())
                @if ($end < $paginator->lastPage() - 1)<span class="page-dots">&hellip;</span>@endif
                <a href="{{ $paginator->url($paginator->lastPage()) }}" class="page-btn">{{ $paginator->lastPage() }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="page-btn" rel="next">&rsaquo;</a>
            @else
                <span class="page-btn disabled">&rsaquo;</span>
            @endif
        </nav>
    </div>
@endif
