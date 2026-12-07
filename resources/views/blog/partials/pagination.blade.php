@if($paginator->hasPages())
    <nav class="bl-pages" aria-label="Pagination">
        @if($paginator->onFirstPage())
            <span class="bl-muted">← Newer</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Newer</a>
        @endif
        <span class="bl-muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Older →</a>
        @else
            <span class="bl-muted">Older →</span>
        @endif
    </nav>
@endif
