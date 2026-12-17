@extends('layouts.admin')
@section('title','Kategori Materi')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Konten / Kategori dan topik</p><h1>Kategori materi</h1><p>Kelola kategori dan topik tanpa memutus hubungan dengan soal yang sudah tersimpan.</p></div><x-sg.button variant="primary" type="button" data-f5-dialog-open="create-category">+ Tambah kategori</x-sg.button></div>
<div>
  <section class="admin-v1-panel">
    <h2>Daftar kategori</h2><p>Pilih kategori untuk mengatur topik dan statusnya.</p>
    <div class="table-scroll"><table class="data-table admin-v1-table"><thead><tr><th>Kode</th><th>Nama</th><th>Topik</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      @forelse($subjects as $subject)
        <tr><td><strong>{{ $subject->code }}</strong></td><td>{{ $subject->name }}</td><td>{{ $subject->topics_count }}</td><td><span class="admin-v1-status {{ $subject->status === 'active' ? 'published' : 'archived' }}">{{ $subject->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td><td><x-sg.action-link :href="\App\Support\PublicReference::url('subjects.admin.show',$subject)">Kelola</x-sg.action-link></td></tr>
      @empty<tr><td colspan="5">Belum ada kategori.</td></tr>@endforelse
    </tbody></table></div>
  </section>

</div>
 
<dialog class="f5-dialog" id="create-category" aria-labelledby="create-category-title" @if($errors->any() && old('_f5_dialog') === 'create-category') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="create-category-title">Tambah kategori</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
<p>Kode kategori bersifat permanen. Contoh: TWK, TIU, TKP, SKB.</p>
<form method="POST" action="{{ route('subjects.admin.store') }}" class="admin-v1-action-form">@csrf <input type="hidden" name="_f5_dialog" value="create-category">
      <label class="admin-v1-field">Kode kategori<input name="code" class="f5-short-code" value="{{ old('code') }}" maxlength="12" placeholder="TWK" required></label>
      <label class="admin-v1-field">Nama kategori<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
      <label class="admin-v1-field f5-short-number">Urutan<input type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order','0') }}"></label>
      <div class="f5-dialog-actions"><x-sg.button variant="primary" :compact="true" type="submit">Tambah kategori</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div></form>
</dialog>
@endsection
