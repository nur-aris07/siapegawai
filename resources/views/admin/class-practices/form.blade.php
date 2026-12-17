@extends('layouts.admin')
@section('title', $practice ? 'Kelola Latihan Kelas' : 'Buat Latihan Kelas')
@section('content')
<div class="f5-admin-detail">
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ \App\Support\PublicReference::url('admin.classes.edit',$learningClass) }}">Kelas</a> / <a href="{{ \App\Support\PublicReference::url('admin.class-practices.index',$learningClass) }}">Latihan</a></p><h1>{{ $practice?->title ?? 'Buat Latihan Kelas' }}</h1><p>Latihan kelas menggunakan timer sesi dan versi soal yang dibekukan saat terbit.</p></div></div>
@if(!$practice || $practice->status==='draft')
<form method="POST" action="{{ $practice ? \App\Support\PublicReference::url('admin.class-practices.update',[$learningClass,$practice]) : \App\Support\PublicReference::url('admin.class-practices.store',$learningClass) }}" class="admin-v1-tryout-editor sg-editor-layout" data-tryout-editor data-search-url="{{ \App\Support\PublicReference::url('admin.class-practices.search',$learningClass) }}">
@csrf @if($practice) @method('PUT') @endif
<section class="admin-v1-panel admin-v1-form-panel"><h2>Pengaturan latihan</h2>
<label class="admin-v1-field">Judul<input name="title" required minlength="5" maxlength="160" value="{{ old('title',$practice?->title) }}"></label>
<label class="admin-v1-field">Deskripsi<textarea name="description" rows="3" maxlength="2500">{{ old('description',$practice?->description) }}</textarea></label>
<div class="admin-v1-editor-row">
<label class="admin-v1-field">Durasi (menit, 5–180)<input name="duration_minutes" type="number" min="5" max="180" required value="{{ old('duration_minutes',$practice?->duration_minutes ?? 30) }}"></label>
<label class="admin-v1-field">Maksimum percobaan (1–5)<input name="max_attempts" type="number" min="1" max="5" required value="{{ old('max_attempts',$practice?->max_attempts ?? 1) }}"></label>
</div>
<div class="admin-v1-editor-row"><label class="admin-v1-field">Materi terkait (opsional)<select name="material_id"><option value="">Tidak terikat materi khusus</option>
@foreach($materials as $material)<option value="{{ \App\Support\PublicReference::value($material) }}" @selected((string)old('material_id',$practice?->material_id)===(string)$material->id)>{{ $material->title }}</option>@endforeach
</select></label>
<label class="admin-v1-field">Urutan<input type="number" name="sort_order" min="0" max="65535" required value="{{ old('sort_order',$practice?->sort_order ?? 0) }}"></label></div>

</section>
@include('admin.bulk-assignment.composer',[
 'composerCreate'=>!$practice, 'composerMax'=>100, 'composerDomain'=>'kelas',
 'composerSearchUrl'=>\App\Support\PublicReference::url('admin.class-practices.search',$learningClass)
])
<div class="admin-v1-editor-actions"><x-sg.button variant="primary" type="submit">{{ $practice ? 'Simpan draft' : 'Buat draft' }}</x-sg.button><x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('admin.class-practices.index',$learningClass)">Batal</x-sg.button></div>
</form>
@if($practice)
@include('admin.bulk-assignment.picker',['bulkDomain'=>'kelas','bulkTarget'=>$practice->id])
@endif
@else
<div class="f5-detail-grid f5-detail-65"><section class="admin-v1-panel"><h2>Versi soal yang dikunci</h2><p>Konten sudah dibekukan dan tidak bisa diubah. Buat latihan baru untuk revisi.</p>@include('admin.partials.f5-pinned-table')</section>
<aside class="f5-detail-side"><section class="admin-v1-panel"><h2>Ringkasan latihan</h2><dl class="f5-metadata"><div><dt>Status</dt><dd><x-f5-status :value="$practice->status" /></dd></div><div><dt>Durasi</dt><dd>{{ $practice->duration_minutes }} menit</dd></div><div><dt>Maks. percobaan</dt><dd>{{ $practice->max_attempts }}</dd></div><div><dt>Jumlah soal</dt><dd>{{ count($selected) }}</dd></div></dl></section>
@if($practice->status==='published')<section class="admin-v1-panel"><h2>Pengelolaan status</h2><p>Arsipkan latihan tanpa menghapus histori peserta.</p>@include('admin.partials.f5-reason-dialog',['dialogId'=>'archive-practice','actionLabel'=>'Arsipkan latihan','actionUrl'=>\App\Support\PublicReference::url('admin.class-practices.archive',[$learningClass,$practice]),'consequence'=>'Riwayat pengerjaan dan versi soal tetap dipertahankan.'])</section>@endif</aside></div>
@endif
@if($practice && $practice->status==='draft')
<section class="admin-v1-panel"><h2>Publikasi latihan</h2><p>Pastikan soal, kunci, dan pembahasan sudah benar. Setelah terbit, versi soal tidak bisa diganti.</p>
<form method="POST" action="{{ \App\Support\PublicReference::url('admin.class-practices.publish',[$learningClass,$practice]) }}">@csrf
<label class="check-line"><input type="checkbox" name="confirmed_review" value="1" required> Saya sudah meninjau soal dan aturan latihan.</label>
<x-sg.button variant="primary" type="submit">Terbitkan Latihan Kelas</x-sg.button></form></section>
@endif
</div>
@endsection
