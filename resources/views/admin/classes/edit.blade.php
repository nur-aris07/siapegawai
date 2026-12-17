@extends('layouts.admin')
@section('title','Kelola kelas')
@section('content')
<div class="admin-v1-class-editor f5-admin-detail">
@include('admin.classes.f5-tabs',['activeClassTab'=>$classTab])
@if($classTab==='settings')
<div class="f5-class-settings f5-detail-grid f5-detail-65"><section class="admin-v1-panel"><h2>Pengaturan kelas</h2>
<form action="{{ \App\Support\PublicReference::url('admin.classes.update',$learningClass) }}" method="POST" class="admin-v1-action-form">@csrf @method('PUT')
<label class="admin-v1-field">Nama<input name="title" required minlength="5" maxlength="160" value="{{ old('title',$learningClass->title) }}"></label>
<label class="admin-v1-field">Deskripsi<textarea name="description" required minlength="15" maxlength="3000" rows="4">{{ old('description',$learningClass->description) }}</textarea></label>
<label class="admin-v1-field">Silabus<textarea name="syllabus" maxlength="6000" rows="4">{{ old('syllabus',$learningClass->syllabus) }}</textarea></label>
<div class="f5-settings-fields"><label class="admin-v1-field">Kapasitas<input type="number" name="capacity" min="1" max="100000" value="{{ old('capacity',$learningClass->capacity) }}"></label>
<label class="admin-v1-field">Status<select name="status" required>
@foreach(['draft'=>'Draft','open'=>'Dibuka','closed'=>'Ditutup'] as $key=>$value)
<option value="{{ $key }}" @selected(old('status',$learningClass->status)===$key)>{{ $value }}</option>
@endforeach
</select></label></div>
<p class="admin-v1-muted">Untuk membuka kelas, terbitkan setidaknya satu materi. Kelas yang sudah memiliki peserta aktif tidak bisa dikembalikan ke Draft.</p>
<x-sg.button variant="primary" type="submit">Simpan perubahan</x-sg.button></form></section>
<aside class="f5-detail-side"><section class="admin-v1-panel"><h2>Ringkasan status</h2><dl class="f5-metadata-list"><div><dt>Status</dt><dd>{{ ['draft'=>'Draft','open'=>'Dibuka','closed'=>'Ditutup'][$learningClass->status] ?? $learningClass->status }}</dd></div><div><dt>Kapasitas</dt><dd>{{ $learningClass->capacity ?? 'Tanpa batas' }}</dd></div></dl><p class="admin-v1-muted">Perubahan pengaturan tidak menghapus riwayat peserta. Ketersediaan kelas mengikuti status dan hak akses yang berlaku.</p></section></aside></div>
@elseif($classTab==='access')
@include('admin.classes.f5-access')
@elseif($selectedMaterial)
@include('admin.classes.f5-material-editor')
@else
<div class="f5-detail-grid f5-detail-65"><section class="admin-v1-panel"><h2>Materi &amp; Bab</h2>
@foreach($chapters as $chapter)<div class="f5-chapter-heading"><strong>{{ $chapter->title }}</strong><small>Urutan {{ $chapter->sort_order }}</small></div>
@forelse($materials->where('chapter_id',$chapter->id) as $material) @include('admin.classes.f5-material-row') @empty <p class="admin-v1-muted">Belum ada materi dalam bab ini.</p> @endforelse
@endforeach
@if($materials->whereNull('chapter_id')->isNotEmpty() || $chapters->isEmpty())<h3 class="f5-chapter-heading">Tanpa bab</h3>@forelse($materials->whereNull('chapter_id') as $material) @include('admin.classes.f5-material-row') @empty <p>Belum ada materi.</p> @endforelse @endif
</section><aside class="f5-detail-side"><section class="admin-v1-panel admin-media-chapters">
<h2>Bab pembelajaran</h2><x-sg.button variant="secondary" type="button" data-f5-dialog-open="create-chapter">+ Tambah bab</x-sg.button>
<dialog class="f5-dialog" id="create-chapter" aria-labelledby="create-chapter-title" @if($errors->any() && old('_f5_dialog') === 'create-chapter') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="create-chapter-title">Tambah bab</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
<p>Kelompokkan materi ke bab. Materi terbit lama tetap utuh dan progres tidak dihitung ulang berdasarkan bab.</p><form method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.chapters.store', $learningClass) }}" class="admin-v1-action-form">@csrf <input type="hidden" name="_f5_dialog" value="create-chapter">
    <label class="admin-v1-field">Nama bab<input name="title" minlength="3" maxlength="160" required value="{{ old('title') }}"></label>
    <label class="admin-v1-field">Urutan bab<input type="number" name="sort_order" min="0" max="65535" value="0"></label>
    <div class="f5-dialog-actions"><x-sg.button variant="secondary" type="submit">Tambahkan bab</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div></form>
</dialog></section>
<section class="admin-v1-panel"><details @if($errors->any()) open @endif><summary>+ Tambah materi baru</summary><p>Materi baru masuk sebagai draft. HTML yang diketik akan ditampilkan sebagai teks, bukan dieksekusi.</p>
<form method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.material.store',$learningClass) }}" class="admin-v1-action-form">@csrf
<label class="admin-v1-field">Judul materi<input name="title" minlength="3" maxlength="160" required value="{{ old('title') }}"></label>
<label class="admin-v1-field">Isi materi<textarea name="content" rows="9" minlength="20" maxlength="20000" required>{{ old('content') }}</textarea></label>
<label class="admin-v1-field">Urutan<input type="number" name="sort_order" min="0" max="65535" value="{{ old('sort_order',0) }}"></label>
<label class="admin-v1-field">Bab (opsional)<select name="chapter_id"><option value="">Tanpa bab</option>@foreach($chapters as $chapter)<option value="{{ \App\Support\PublicReference::value($chapter) }}" @selected((string)old('chapter_id')===(string)$chapter->id)>{{ $chapter->title }}</option>@endforeach</select></label>
<x-sg.button variant="primary" type="submit">Simpan materi draft</x-sg.button></form></details></section></aside></div>
@endif
</div>
@endsection
