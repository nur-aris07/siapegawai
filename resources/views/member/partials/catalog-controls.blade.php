@if($catalogSearch || $catalogTabs)
<div class="participant-catalog-controls" data-catalog-controls>
    @if($catalogTabs)
        <nav class="participant-catalog-tabs" aria-label="Akses katalog">
            <a href="{{ request()->url().'?'.http_build_query(array_filter(['access'=>'tersedia','q'=>$catalogTerm],fn($v)=>$v!=='')) }}" @if($catalogAccess==='tersedia') aria-current="page" @endif>Tersedia ({{ $catalogAvailable->total() }})</a>
            <a href="{{ request()->url().'?'.http_build_query(array_filter(['access'=>'paket-lain','q'=>$catalogTerm],fn($v)=>$v!=='')) }}" @if($catalogAccess==='paket-lain') aria-current="page" @endif>Paket lain ({{ $catalogLocked->total() }})</a>
        </nav>
    @endif
    @if($catalogSearch)
        <form method="GET" action="{{ request()->url() }}" class="participant-search" role="search">
            <input type="hidden" name="access" value="{{ $catalogAccess }}">
            <label class="participant-visually-hidden" for="catalog-search">Cari konten</label>
            <div class="participant-filter-actions"><input id="catalog-search" name="q" type="search" maxlength="100" value="{{ $catalogTerm }}" placeholder="Cari judul atau kode"><x-sg.button variant="secondary" type="submit">Cari</x-sg.button>@if($catalogTerm!=='')<x-sg.action-link class="text-link" :href="request()->url().'?access='.$catalogAccess">Reset</x-sg.action-link>@endif</div>
        </form>
    @endif
</div>
@endif
