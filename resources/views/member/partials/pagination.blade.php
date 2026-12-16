@if($paginator->hasPages())
<nav class="participant-pagination" aria-label="{{ $paginationLabel ?? 'Halaman daftar' }}" data-participant-pagination>
    @if($paginator->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<x-sg.button variant="secondary" :href="$paginator->url(min($paginator->currentPage()-1,$paginator->lastPage())).($paginationAnchor ?? '')" rel="prev">← Sebelumnya</x-sg.button>@endif
    <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ $paginator->total() }} item</span>
    @if($paginator->hasMorePages())<x-sg.button variant="secondary" :href="$paginator->nextPageUrl().($paginationAnchor ?? '')" rel="next">Berikutnya →</x-sg.button>@else<span aria-disabled="true">Berikutnya</span>@endif
</nav>
@endif
