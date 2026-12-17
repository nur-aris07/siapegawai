@php
    $summary=$progress[$item->id] ?? ['total'=>0,'completed'=>0,'percent'=>0];
@endphp
<article class="workspace-line participant-catalog-row">
    <div>
        <h3>{{ $item->title }}</h3>
        @if($lockedItem)
            <p>Akses mengikuti paket.</p>
        @else
            <p class="participant-catalog-description">{{ $item->description }}</p>
            @if($summary['total'] > 0)
                <div class="participant-material-progress">
                    <span>{{ $summary['completed'] }}/{{ $summary['total'] }} materi selesai</span>
                    <progress aria-label="{{ $item->title }} — {{ $summary['completed'] }} dari {{ $summary['total'] }} materi selesai" value="{{ $summary['completed'] }}" max="{{ $summary['total'] }}"></progress>
                </div>
            @else
                <p>Belum ada materi terbit</p>
            @endif
        @endif
    </div>
    @if($lockedItem)
        <div><span class="state-tag">Akses terkunci</span><p><x-sg.action-link class="text-link" :href="route('page.paket')">Lihat paket →</x-sg.action-link></p></div>
    @else
        <x-sg.action-link class="text-link" :href="\App\Support\PublicReference::url('member.classes.show',$item)">Buka materi →</x-sg.action-link>
    @endif
</article>
