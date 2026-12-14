@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Paginación">
    @if ($paginator->onFirstPage())
        <span class="pager-btn is-disabled"><x-icon name="back" /> Anterior</span>
    @else
        <a class="pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="back" /> Anterior</a>
    @endif

    @if (method_exists($paginator, 'lastPage'))
        <span class="pager-info">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
    @else
        <span class="pager-info">Página {{ $paginator->currentPage() }}</span>
    @endif

    @if ($paginator->hasMorePages())
        <a class="pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente <x-icon name="next" /></a>
    @else
        <span class="pager-btn is-disabled">Siguiente <x-icon name="next" /></span>
    @endif
</nav>
@endif
