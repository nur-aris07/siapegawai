@extends('layouts.admin')
@section('title','QC Soal — '.$question->code)
@section('content')
<div class="qi-page f5-admin-detail f5-qc-detail">
 <div class="admin-v1-heading qi-heading"><div><p class="admin-v1-crumb"><a href="{{ \App\Support\PublicReference::url('questions.qc.index') }}">QC Workspace</a> / {{ $question->code }}</p><h1>QC: {{ $question->code }}</h1><p>Versi {{ $version->version_number }} · <x-f5-status :value="$version->review_status" /> · Status QC <x-f5-status :value="$review['status']" /></p></div><x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('questions.admin.edit',$question)">Buka editor</x-sg.button></div>
 <div class="qi-callout qi-callout-info" role="note">Hanya review internal. Hak media tidak diverifikasi otomatis; GP-02 tetap OPEN.</div>
 <div class="f5-detail-grid f5-detail-62"><section class="admin-v1-panel qi-panel"><h2>Versi yang sedang ditinjau</h2><p class="f5-qc-stem">{{ $version->body ?: 'Pertanyaan berbasis gambar' }}</p>
 @foreach($version->media->where('slot','stem') as $media)<figure><img class="qi-qc-media-image" src="{{ \App\Support\PublicReference::url('questions.admin.media.preview',[$question,$media]) }}" alt="{{ $media->alt_text ?: 'Gambar soal dalam peninjauan' }}" loading="lazy"><figcaption>{{ $media->slot }} #{{ $media->position }} · {{ $media->caption }}</figcaption></figure>@endforeach
 <ul class="f5-qc-options">
 @foreach($version->options as $option)
 <li><strong>{{ $option->label }}.</strong><div>{{ $option->body ?: '(gambar)' }} @foreach($version->media->where('slot','option_'.$option->label) as $media)<figure><img class="qi-qc-media-image" src="{{ \App\Support\PublicReference::url('questions.admin.media.preview',[$question,$media]) }}" alt="{{ $media->alt_text ?: 'Gambar soal dalam peninjauan' }}" loading="lazy"><figcaption>{{ $media->slot }} #{{ $media->position }} · {{ $media->caption }}</figcaption></figure>@endforeach</div> @if($option->is_correct) <strong class="f5-status f5-status--success">Kunci</strong> 
@endif
</li>
 
@endforeach

 </ul><div class="f5-qc-explanation"><h3>Pembahasan</h3><p>{{ $version->explanation ?: '(gambar)' }}</p> @foreach($version->media->where('slot','explanation') as $media)<figure><img class="qi-qc-media-image" src="{{ \App\Support\PublicReference::url('questions.admin.media.preview',[$question,$media]) }}" alt="{{ $media->alt_text ?: 'Gambar soal dalam peninjauan' }}" loading="lazy"><figcaption>{{ $media->slot }} #{{ $media->position }} · {{ $media->caption }}</figcaption></figure>@endforeach</div>
 <p class="qi-muted">Hash substansi: <code>{{ $review['hash'] }}</code></p></section>
 <aside class="f5-detail-side"><section class="admin-v1-panel qi-panel"><h2>Keputusan internal untuk hash ini</h2>
 @if($review['status']==='STALE')<p role="alert">Konten atau media berubah sejak review terakhir. Tinjau ulang sebelum menyimpan keputusan.</p>
@endif

 <form method="POST" action="{{ \App\Support\PublicReference::url('questions.qc.mark',$question) }}">
@csrf

 <input type="hidden" name="hash" value="{{ $review['hash'] }}">
 <label for="qc-decision">Keputusan</label><select id="qc-decision" name="decision" required><option value="NEEDS_REVISION" @selected(old('decision',$review['status'])!=='REVIEWED_INTERNAL')>Perlu revisi</option><option value="REVIEWED_INTERNAL" @selected(old('decision',$review['status'])==='REVIEWED_INTERNAL')>Sudah ditinjau internal</option></select>
 <label for="qc-notes">Catatan reviewer</label><textarea id="qc-notes" name="notes" maxlength="500" rows="3">{{ old('notes',$review['notes']) }}</textarea>
 @if($errors->any())<div role="alert">{{ $errors->first() }}</div>
@endif

 <x-sg.button variant="primary" type="submit">Simpan QC versi ini</x-sg.button></form></section>
<section class="admin-v1-panel qi-panel"><h2>Riwayat QC</h2><p>10 catatan terbaru untuk versi ini. Keputusan lama tidak berlaku untuk hash yang berubah.</p><ol class="f5-qc-history">@forelse($history as $event)<li><x-f5-status :value="data_get($event->after_summary,'decision')" /><small>{{ $event->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</small><p>{{ data_get($event->after_summary,'notes') ?: 'Tanpa catatan' }}</p><small>Hash saat review: <code>{{ data_get($event->after_summary,'hash') }}</code></small></li>@empty<li>Belum ada review internal.</li>@endforelse</ol></section></aside></div>
</div>
@endsection
