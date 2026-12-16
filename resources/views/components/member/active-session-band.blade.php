@props(['headingId','sectionId'=>null])
<section class="participant-active-band" @if($sectionId) id="{{ $sectionId }}" @endif aria-labelledby="{{ $headingId }}">
    <h2 id="{{ $headingId }}">Sesi sedang berjalan</h2>
    <div class="participant-active-items">{{ $slot }}</div>
</section>
