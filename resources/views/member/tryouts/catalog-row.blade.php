<article class="workspace-line member-package-line participant-catalog-row"><div><div class="member-eyebrow">{{ $item->code }} · {{ $item->items_count }} soal</div><h3>{{ $item->name }}</h3>@if($item->description && trim($item->description)!=='Selesaikan soal dalam batas waktu yang disediakan.')<p>{{ $item->description }}</p>@endif<p>{{ $item->duration_minutes }} menit · @if($lockedItem)Maks. {{ $item->max_attempts }} percobaan @else Sisa {{ max(0,$item->max_attempts-(int)($counts[$item->id] ?? 0)) }} dari {{ $item->max_attempts }} percobaan @endif</p></div>
<div class="member-line-actions">
@if($lockedItem)
<span class="state-tag">Akses terkunci</span><x-sg.action-link class="text-link" :href="route('page.paket')">Lihat paket →</x-sg.action-link>
@elseif($activeIds->has($item->id))
<span class="state-tag">Sedang dikerjakan</span><x-sg.action-link class="text-link" :href="\App\Support\PublicReference::url('member.tryouts.take',$activeIds[$item->id])">Lanjutkan sesi →</x-sg.action-link>
@elseif((int)($counts[$item->id] ?? 0)<$item->max_attempts)
<form method="POST" action="{{ \App\Support\PublicReference::url('member.tryouts.start',$item) }}">@csrf <x-sg.button variant="secondary" type="submit">Mulai tryout →</x-sg.button></form>
@else
<span class="state-tag">Batas percobaan tercapai</span>
@endif
@unless($lockedItem)
@foreach($recent[$item->id] ?? [] as $done)
<x-sg.action-link class="text-link" :href="\App\Support\PublicReference::url('member.tryouts.result',$done)">Hasil &amp; ulasan {{ $done->attempt_number }} →</x-sg.action-link>
@endforeach
@endunless
</div></article>
