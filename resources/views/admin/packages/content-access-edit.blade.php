@extends('layouts.admin')
@section('title','Ubah klasifikasi konten')
@section('content')
<div class="sg-classification-editor">
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ \App\Support\PublicReference::url('admin.learning.content-access',['kind'=>$kind]) }}">Klasifikasi Konten</a> / Ubah</p><h1>Ubah klasifikasi konten</h1><p>Tinjau akses sebelum mengonfirmasi perubahan.</p></div></div>
<section class="admin-v1-panel pkg-detail-narrow"><div class="pkg-request-summary"><div><h2>{{ $title }}</h2><p class="pkg-muted">{{ $code }}</p></div><span class="pkg-status">{{ ['general'=>'Umum','package'=>'Khusus paket','enrollment'=>'Pemberian akses manual'][$item->entitlement_access]??'Tidak dikenal' }}</span></div>
<form class="pkg-detail-form" data-sg-classification method="POST" action="{{ route('admin.learning.content-access.save') }}">@csrf
<input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="id" value="{{ \App\Support\PublicReference::value($item) }}"><input type="hidden" name="expected_access" value="{{ $item->entitlement_access }}">
<label>Klasifikasi baru<select name="access" aria-describedby="sg-classification-transition">@foreach(($kind==='class'?['general'=>'Umum','package'=>'Khusus paket','enrollment'=>'Pemberian akses manual']:['general'=>'Umum','package'=>'Khusus paket']) as $key=>$label)<option value="{{ $key }}" @selected(old('access',$item->entitlement_access)===$key)>{{ $label }}</option>@endforeach</select></label>
<div class="pkg-notice"><strong><svg class="icon sg-impact-icon" aria-hidden="true"><use href="#ic-alert-circle"></use></svg> Dampak perubahan</strong><p>Umum dapat diakses peserta aktif; khusus paket hanya melalui hak paket. @if($kind==='class') Kelas otomatis harus tanpa batas kapasitas. Akses manual diberikan oleh admin. @endif Status publikasi dan histori tidak berubah.</p></div>
<p class="sg-classification-transition" id="sg-classification-transition" data-sg-transition role="status" aria-live="polite">Belum ada perubahan klasifikasi.</p>
<label class="pkg-check"><input type="checkbox" name="confirmed" value="1" required> Saya memahami dampak perubahan hak akses ini.</label>
<div class="pkg-modal-buttons"><x-sg.button variant="primary" type="submit" data-sg-classification-submit :disabled="true">Konfirmasi dan simpan</x-sg.button><x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('admin.learning.content-access',['kind'=>$kind])">Batal</x-sg.button></div></form><noscript><p>Aktifkan JavaScript untuk mengonfirmasi perubahan klasifikasi.</p></noscript></section>
</div>
@endsection
