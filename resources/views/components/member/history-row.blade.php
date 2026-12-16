@props(['title','meta'=>null,'status','score'=>null,'scoreDetail'=>null,'href','active'=>false])
<article {{ $attributes->class(['member-history-record','participant-history-row']) }}>
    <div class="member-history-record-main">
        <h3>{{ $title }}</h3>
        <div class="participant-history-meta">
            @if($meta)<span>{{ $meta }}</span>@endif
            <x-f5-status :value="$status" />
        </div>
    </div>
    <div class="member-history-result">
        @if($score !== null)
            <strong>{{ $score }}</strong>
            @if($scoreDetail)<span>{{ $scoreDetail }}</span>@endif
        @else
            <span>Belum ada skor</span>
        @endif
    </div>
    <x-sg.action-link :href="$href" class="text-link participant-history-action" :arrow="true">{{ $active ? 'Lanjutkan sesi' : 'Hasil & ulasan' }}</x-sg.action-link>
</article>
