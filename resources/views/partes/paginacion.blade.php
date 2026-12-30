@if ($paginator->hasPages())
<nav class="paginas" aria-label="Páginas">
    @if ($paginator->onFirstPage())<span class="btn btn--chico" aria-disabled="true">‹ Anterior</span>
    @else<a class="btn btn--chico" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a>@endif
    <span class="texto-tenue">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a class="btn btn--chico" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente ›</a>
    @else<span class="btn btn--chico" aria-disabled="true">Siguiente ›</span>@endif
</nav>
@endif
