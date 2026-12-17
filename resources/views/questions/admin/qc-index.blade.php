@extends('layouts.admin')
@section('title','Content Studio — QC Soal')
@section('content')
<div class="qi-page f5-admin-detail f5-qc-list" data-f5-qc-url="{{ \App\Support\PublicReference::url('questions.qc.index') }}">
 <div class="admin-v1-heading qi-heading"><div><p class="admin-v1-crumb"><a href="{{ route('questions.admin.index') }}">Bank Soal</a> / Content Studio</p><h1>QC Workspace</h1><p>Review internal terikat hash versi soal. Tidak mengubah status publikasi, hak media atau GP-02.</p></div><x-sg.button variant="secondary" :href="route('questions.import.index')">Impor soal bergambar</x-sg.button></div>
 <div class="qi-callout qi-callout-info" role="note">Status ditinjau internal bukan persetujuan akademik independen. Perubahan teks atau gambar menyebabkan status perlu tinjau ulang (STALE).</div>
 <nav class="f5-context-tabs f5-qc-tabs" aria-label="Ringkasan status QC">
 @foreach([''=>'Semua','UNREVIEWED'=>'Belum ditinjau','NEEDS_REVISION'=>'Perlu revisi','REVIEWED_INTERNAL'=>'Ditinjau internal','STALE'=>'Perlu tinjau ulang'] as $key=>$label)
 <a data-qc-tab="{{ $key }}" href="{{ \App\Support\PublicReference::url('questions.qc.index',['code'=>$code,'topic_id'=>$topicId,'qc_status'=>$key,'length'=>$length,'sort'=>$sort,'direction'=>$direction]) }}" @if($status===$key) aria-current="page" @endif>{{ $label }} <span data-qc-count="{{ $key }}">{{ $key===''?array_sum($counts):$counts[$key] }}</span></a>
 @endforeach</nav>
 <form class="f5-qc-toolbar" data-qc-filter method="GET" action="{{ \App\Support\PublicReference::url('questions.qc.index') }}" aria-label="Cari dan filter status QC">
   <label class="admin-v1-field">Kode soal<input type="search" id="qc-code" name="code" maxlength="48" pattern="[A-Za-z0-9\-]*" value="{{ $code }}" placeholder="TIU-001"></label>
   <label class="admin-v1-field">Topik<select id="qc-topic" name="topic_id"><option value="">Semua topik</option>@foreach($topics as $topic)<option value="{{ \App\Support\PublicReference::value($topic) }}" @selected($topicId===$topic->id)>{{ $topic->name }}</option>@endforeach</select></label>
   <label class="admin-v1-field">Status QC<select id="qc-status" name="qc_status"><option value="">Semua status</option>@foreach(['UNREVIEWED'=>'Belum ditinjau','NEEDS_REVISION'=>'Perlu revisi','REVIEWED_INTERNAL'=>'Ditinjau internal','STALE'=>'Perlu tinjau ulang'] as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach</select></label>
   <label class="admin-v1-field f5-qc-length">Baris<select name="length" id="qc-length">@foreach([15,30,50] as $size)<option value="{{ $size }}" @selected($length===$size)>{{ $size }}</option>@endforeach</select></label>
   <x-sg.button variant="secondary" :compact="true" type="submit">Terapkan</x-sg.button><x-sg.action-link :href="\App\Support\PublicReference::url('questions.qc.index')" data-qc-reset>Reset</x-sg.action-link>
 </form>
 <section class="admin-v1-panel qi-panel f5-qc-dataset"><div class="table-scroll" tabindex="0" role="region" aria-label="Daftar QC soal"><table class="data-table admin-v1-table qi-table"><thead><tr>
 @foreach(['code'=>'Kode','version'=>'Versi','qc'=>'Status QC','editorial'=>'Editorial'] as $key=>$label)
 <th scope="col" data-qc-heading="{{ $key }}" aria-sort="{{ $sort===$key?($direction==='asc'?'ascending':'descending'):'none' }}"><a data-qc-sort="{{ $key }}" data-direction="{{ $sort===$key && $direction==='asc'?'desc':'asc' }}" href="{{ \App\Support\PublicReference::url('questions.qc.index',['code'=>$code,'topic_id'=>$topicId,'qc_status'=>$status,'length'=>$length,'sort'=>$key,'direction'=>$sort===$key && $direction==='asc'?'desc':'asc']) }}">{{ $label }} <span aria-hidden="true">{{ $sort===$key?($direction==='asc'?'↑':'↓'):'↕' }}</span></a></th>
 @endforeach<th scope="col">Aksi</th></tr></thead><tbody data-qc-rows>
 @forelse($questions as $row)<tr><td>{{ $row['code'] }}</td><td>{{ $row['version'] ?? '—' }}</td><td><x-f5-status :value="$row['qc']" /></td><td><x-f5-status :value="$row['editorial']" /></td><td><x-sg.action-link :href="$row['detail_url']" class="admin-v1-inline-link">Tinjau</x-sg.action-link></td></tr>
 @empty<tr><td colspan="5">Tidak ditemukan soal sesuai filter.</td></tr>@endforelse
 </tbody></table></div></section>
 <div class="f5-qc-pagination" data-qc-plain><span>{{ $questions->firstItem() ?? 0 }}–{{ $questions->lastItem() ?? 0 }} dari {{ $questions->total() }} soal</span><div>@if($questions->previousPageUrl())<x-sg.button variant="secondary" :compact="true" :href="$questions->previousPageUrl()">Sebelumnya</x-sg.button>@endif @if($questions->nextPageUrl())<x-sg.button variant="secondary" :compact="true" :href="$questions->nextPageUrl()">Berikutnya</x-sg.button>@endif</div></div>
 <div class="f5-qc-pagination" data-qc-ajax hidden><span data-qc-info role="status" aria-live="polite"></span><div><x-sg.button variant="secondary" :compact="true" type="button" data-qc-prev>Sebelumnya</x-sg.button><span data-qc-page></span><x-sg.button variant="secondary" :compact="true" type="button" data-qc-next>Berikutnya</x-sg.button></div></div>
 <p data-qc-error role="alert" hidden>Data tidak dapat dimuat. <x-sg.button variant="secondary" :compact="true" type="button" data-qc-retry>Coba lagi</x-sg.button></p>
</div>
@endsection
