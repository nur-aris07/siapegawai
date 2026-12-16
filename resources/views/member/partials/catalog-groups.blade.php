@include('member.partials.catalog-controls')
@foreach(['tersedia'=>$catalogAvailable,'paket-lain'=>$catalogLocked] as $accessGroup=>$catalogItems)
    @if(($catalogTabs && $catalogAccess===$accessGroup) || (!$catalogTabs && ($accessGroup==='tersedia' || $catalogItems->total()>0)))
        <section class="participant-catalog-group" data-catalog-group="{{ $accessGroup }}" aria-labelledby="catalog-{{ $accessGroup }}-title">
            <h2 id="catalog-{{ $accessGroup }}-title">{{ $accessGroup==='tersedia' ? 'Tersedia untuk Anda' : 'Tersedia di paket lain' }}</h2>
            <div class="workspace-lines">
            @forelse($catalogItems as $catalogItem)
                @include($catalogRow,['item'=>$catalogItem,'lockedItem'=>$accessGroup==='paket-lain'])
            @empty
                <div class="workspace-note"><p>{{ $catalogTerm!=='' ? 'Tidak ada konten yang cocok dengan pencarian.' : ($accessGroup==='tersedia' ? 'Belum ada konten yang tersedia untuk Anda.' : 'Tidak ada konten paket lain.') }}</p></div>
            @endforelse
            </div>
            @include('member.partials.pagination',['paginator'=>$catalogItems,'paginationLabel'=>'Halaman katalog'])
        </section>
    @endif
@endforeach
