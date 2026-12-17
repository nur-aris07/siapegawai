@extends('layouts.admin')
@section('title','Kelola Materi '.$subject->code)
@section('content')
<div class="f5-subject-detail"><div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ route('subjects.admin.index') }}">Kategori materi</a> / {{ $subject->code }}</p><h1>{{ $subject->code }} · {{ $subject->name }}</h1><p>Topik yang sudah digunakan soal harus dipertahankan untuk menjaga riwayat materi.</p></div></div>
<div class="admin-v1-catalog-grid">
  <section class="admin-v1-panel">
    <h2>Pengaturan kategori</h2>
    <form method="POST" action="{{ \App\Support\PublicReference::url('subjects.admin.update',$subject) }}" class="admin-v1-action-form">@csrf @method('PUT')
      <label class="admin-v1-field">Kode permanen<input class="f5-short-code" value="{{ $subject->code }}" readonly></label>
      <label class="admin-v1-field">Nama kategori<input name="name" value="{{ old('name',$subject->name) }}" maxlength="120" required></label>
      <div class="admin-v1-editor-row">
        <label class="admin-v1-field">Status<select name="status"><option value="active" @selected($subject->status === 'active')>Aktif</option><option value="inactive" @selected($subject->status === 'inactive')>Nonaktif</option></select></label>
        <label class="admin-v1-field f5-short-number">Urutan<input name="sort_order" type="number" min="0" max="9999" value="{{ $subject->sort_order }}" required></label>
      </div>
      <x-sg.button variant="secondary" :compact="true" type="submit">Simpan kategori</x-sg.button>
    </form>
    @if($subject->topics()->count()===0)
      <x-sg.button variant="destructive" :compact="true" type="button" data-f5-dialog-open="delete-category">Hapus kategori kosong</x-sg.button><dialog id="delete-category" class="f5-dialog" aria-labelledby="delete-category-title"><div class="f5-dialog-head"><h2 id="delete-category-title">Hapus kategori kosong</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div><form method="POST" action="{{ \App\Support\PublicReference::url('subjects.admin.destroy',$subject) }}" class="admin-v1-action-form">@csrf @method('DELETE')<label class="check-line"><input name="confirmed_delete" type="checkbox" value="1" required> Saya memahami kategori ini akan dihapus.</label><x-sg.button variant="destructive" :compact="true" type="submit">Hapus kategori</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form></dialog>
    @endif
  </section>
  <section class="admin-v1-panel">
    <h2>Topik kategori</h2><dl class="f5-metadata-list"><div><dt>Jumlah topik</dt><dd>{{ $topics->count() }}</dd></div><div><dt>Status kategori</dt><dd>{{ $subject->status === 'active' ? 'Aktif' : 'Nonaktif' }}</dd></div></dl><p>Topik baru akan tersedia di formulir soal jika kategori aktif.</p>
<x-sg.button variant="primary" type="button" data-f5-dialog-open="create-topic">+ Tambah topik</x-sg.button>
<dialog class="f5-dialog" id="create-topic" aria-labelledby="create-topic-title" @if($errors->any() && old('_f5_dialog') === 'create-topic') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="create-topic-title">Tambah topik</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
    <form method="POST" action="{{ \App\Support\PublicReference::url('subjects.admin.topics.store',$subject) }}" class="admin-v1-action-form">@csrf <input type="hidden" name="_f5_dialog" value="create-topic">
      <label class="admin-v1-field">Nama topik<input name="name" value="{{ old('name') }}" maxlength="150" required></label>
      <label class="admin-v1-field f5-short-number">Urutan<input type="number" name="sort_order" min="0" max="9999" value="0"></label>
      <div class="f5-dialog-actions"><x-sg.button variant="primary" :compact="true" type="submit">Tambah topik</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div></form>
</dialog>
  </section>
</div>
<section class="admin-v1-panel admin-v1-catalog-topics"><h2>Topik dalam {{ $subject->code }}</h2>
  @forelse($topics as $topic)
    <div class="admin-v1-topic-row">
      <form method="POST" action="{{ \App\Support\PublicReference::url('subjects.admin.topics.update',$topic) }}" class="admin-v1-topic-form">@csrf @method('PUT')
        <div class="admin-v1-topic-heading"><strong>{{ $topic->slug }}</strong><span class="admin-v1-muted">{{ $topic->questions_count }} soal</span></div>
        <label class="admin-v1-field">Nama topik<input name="name" value="{{ $topic->name }}" maxlength="150" required></label>
        <label class="admin-v1-field">Status<select name="status"><option value="active" @selected($topic->status==='active')>Aktif</option><option value="inactive" @selected($topic->status==='inactive')>Nonaktif</option></select></label>
        <label class="admin-v1-field f5-short-number">Urutan<input type="number" name="sort_order" value="{{ $topic->sort_order }}" min="0" max="9999" required></label>
        <x-sg.button variant="secondary" :compact="true" type="submit">Simpan</x-sg.button>
      </form>
      @if($topic->questions_count===0)
        <x-sg.action-link :danger="true" data-f5-dialog-open="delete-topic-{{ \App\Support\PublicReference::value($topic) }}">Hapus topik</x-sg.action-link><dialog id="delete-topic-{{ \App\Support\PublicReference::value($topic) }}" class="f5-dialog" aria-labelledby="delete-topic-{{ \App\Support\PublicReference::value($topic) }}-title"><div class="f5-dialog-head"><h2 id="delete-topic-{{ \App\Support\PublicReference::value($topic) }}-title">Hapus topik kosong</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div><p>Topik: <strong>{{ $topic->name }}</strong></p><form method="POST" action="{{ \App\Support\PublicReference::url('subjects.admin.topics.destroy',$topic) }}" class="admin-v1-topic-delete">@csrf @method('DELETE')<label class="check-line"><input type="checkbox" name="confirmed_delete" value="1" required> Hapus topik kosong</label><x-sg.button variant="destructive" :compact="true" type="submit">Hapus</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form></dialog>
      @else <p class="admin-v1-muted">Topik memiliki soal, gunakan status Nonaktif alih-alih menghapus.</p> @endif
    </div>
  @empty<p>Belum ada topik.</p>@endforelse
</section>
</div>
@endsection
