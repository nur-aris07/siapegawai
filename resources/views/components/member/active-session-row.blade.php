@props(['title','meta','href','note'=>null])
<article class="participant-active-row">
    <div class="participant-active-copy">
        <h3>{{ $title }}</h3>
        <p>{{ $meta }}</p>
        @if($note)<p>{{ $note }}</p>@endif
    </div>
    <x-sg.button variant="primary" :href="$href">Lanjutkan sesi →</x-sg.button>
</article>
