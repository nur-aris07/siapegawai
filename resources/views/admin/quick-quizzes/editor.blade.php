@extends('layouts.admin')
@section('title', $quiz ? 'Edit Quiz Kilat' : 'Buat Quiz Kilat')
@section('content')
<div class="admin-quick-quizzes">
  <div class="admin-v1-heading"><div><p class="admin-v1-crumb">Konten latihan / <a href="{{ route('admin.quick-quizzes.index') }}">Quiz Kilat</a> / {{ $quiz ? 'Pengelolaan' : 'Buat draft' }}</p>
    <h1>{{ $quiz ? 'Quiz Kilat: '.$quiz->code : 'Buat Quiz Kilat' }}</h1>
    <p>Jumlah soal saat publikasi: 30–40. Waktu berlaku untuk <strong>setiap soal</strong>; bukan waktu keseluruhan quiz.</p></div>
    
  </div>
  @if($quiz && (!$draft || $quiz->status==='archived'))
  <div class="f5-detail-grid f5-detail-65 f5-qq-management">
    <div class="f5-detail-side">
      @if($quiz->currentVersion)
      <section class="admin-v1-panel"><h2>Versi terbit tetap terkunci</h2>
    <p class="admin-v1-muted">Versi v{{ $quiz->currentVersion->version_number }}: {{ $quiz->currentVersion->title }} · {{ $quiz->currentVersion->seconds_per_question }} detik/soal.</p>
    <p>Revisi disiapkan dalam draft baru, tanpa menimpa versi yang sudah terbit.</p></section>
      @endif
      <section class="admin-v1-panel"><h2>Riwayat versi</h2>
      <div class="admin-qq-version-history">
      @foreach($quiz->versions()->withCount('items')->orderByDesc('version_number')->get() as $version)
        <p>v{{ $version->version_number }} · {{ $version->status === 'published' ? 'Terbit' : 'Draft' }} · {{ $version->items_count }} soal · {{ $version->seconds_per_question }} detik/soal · {{ $version->title }}</p>
      @endforeach
      </div>
    </section>
    </div>
    <aside class="f5-detail-side">
      <section class="admin-v1-panel"><h2>Ringkasan quiz</h2>
        <dl class="f5-metadata-list"><div><dt>Kode</dt><dd>{{ $quiz->code }}</dd></div><div><dt>Status</dt><dd><x-f5-status :value="$quiz->status" /></dd></div>
        @if($quiz->currentVersion)<div><dt>Versi terbit</dt><dd>v{{ $quiz->currentVersion->version_number }}</dd></div><div><dt>Jumlah soal</dt><dd>{{ $quiz->currentVersion->items()->count() }}</dd></div><div><dt>Waktu tiap soal</dt><dd>{{ $quiz->currentVersion->seconds_per_question }} detik</dd></div>@endif
        </dl>
        @if($quiz->status==='published' && !$draft && $quiz->currentVersion)
          <form class="admin-qq-action" method="POST" action="{{ \App\Support\PublicReference::url('admin.quick-quizzes.revision.start',$quiz) }}">@csrf<x-sg.button variant="primary" type="submit">Buat revisi v{{ $quiz->currentVersion->version_number+1 }}</x-sg.button></form>
          <p class="admin-v1-muted">Tidak ada draft aktif.</p>
        @elseif($quiz->status==='archived')
          <p>Quiz diarsipkan. Riwayat versi disimpan. Pengeditan dan penerbitan baru tidak tersedia.</p>
        @endif
      </section>
      @if($quiz->status==='published' && !$draft)
      <section class="admin-v1-panel"><h2>Pengelolaan status</h2><p>Pengarsipan menghentikan akses baru, tanpa menghapus riwayat versi.</p>
      @include('admin.partials.f5-reason-dialog',['dialogId'=>'archive-qq','actionLabel'=>'Arsipkan quiz','actionUrl'=>\App\Support\PublicReference::url('admin.quick-quizzes.archive',$quiz),'consequence'=>'Quiz terbit tidak dihapus. Akses baru dihentikan; riwayat versi tetap tersimpan.','minReason'=>10])
      </section>
      @endif
    </aside>
  </div>
  @else
  @if($quiz && $quiz->currentVersion)
  <section class="admin-v1-panel"><h2>Versi terbit tetap terkunci</h2>
    <p class="admin-v1-muted">Versi v{{ $quiz->currentVersion->version_number }}: {{ $quiz->currentVersion->title }} · {{ $quiz->currentVersion->seconds_per_question }} detik/soal.</p>
    <p>Revisi disiapkan dalam draft baru, tanpa menimpa versi yang sudah terbit.</p></section>
  @endif
  <form method="POST" class="admin-qq-editor sg-editor-layout" action="{{ $quiz ? \App\Support\PublicReference::url('admin.quick-quizzes.update',$quiz) : route('admin.quick-quizzes.store') }}" data-qq-editor data-search-url="{{ route('admin.quick-quizzes.search') }}">
    @csrf @if($quiz) @method('PUT') @endif
    <section class="admin-v1-panel admin-v1-form-panel">
      <h2>Identitas dan aturan pengerjaan</h2>
      @if(!$quiz)<label class="admin-v1-field">Kode quiz<input name="code" value="{{ old('code') }}" maxlength="48" pattern="[A-Za-z][A-Za-z0-9-]*" required></label>@endif
      @if(!$quiz) @include('admin.packages.create-access',['kind'=>'qq']) @endif
      <label class="admin-v1-field">Judul quiz<input name="title" maxlength="180" required value="{{ old('title',$draft?->title ?? '') }}"></label>
      <label class="admin-v1-field">Deskripsi<textarea name="description" rows="3" maxlength="2500">{{ old('description',$draft?->description??'') }}</textarea></label>
      <label class="admin-v1-field">Waktu tiap soal (5–180 detik)<input type="number" min="5" max="180" name="seconds_per_question" required value="{{ old('seconds_per_question',$draft?->seconds_per_question??'') }}"></label>
      <p class="admin-v1-muted">Jawaban akan dikunci saat dipilih/timeout. Feedback tetap 3 detik menggunakan pembahasan dari versi soal yang sama. Pengaturan timer harus tersimpan oleh server.</p>
    
</section>
    @include('admin.bulk-assignment.composer',[
      'composerCreate'=>!$quiz, 'composerMax'=>40, 'composerDomain'=>'qq',
      'composerSearchUrl'=>route('admin.quick-quizzes.search')
    ])
    <div class="admin-qq-actions"><x-sg.button variant="primary" type="submit">Simpan draft</x-sg.button><x-sg.button variant="secondary" :href="route('admin.quick-quizzes.index')">Batal</x-sg.button></div>
  </form>
  @if($quiz && $draft)
    @include('admin.bulk-assignment.picker',['bulkDomain'=>'qq','bulkTarget'=>$quiz->id])
    <section class="admin-v1-panel"><h2>Terbitkan versi v{{ $draft->version_number }}</h2>
      <p>Pastikan susunan sudah disimpan dan ditinjau. Publikasi mengunci versi ini; pengerjaan peserta tetap ditutup sampai kuota diimplementasikan.</p>
      <form method="POST" action="{{ \App\Support\PublicReference::url('admin.quick-quizzes.publish',$quiz) }}">@csrf
        <label class="admin-qq-checkbox"><input type="checkbox" name="confirmed_review" value="1" required> Saya telah meninjau jumlah, urutan, timer, dan kelayakan soal.</label>
        <x-sg.button variant="primary" :compact="true" type="submit">Terbitkan versi v{{ $draft->version_number }}</x-sg.button>
      </form>
    </section>
  @endif
  @if($quiz)
  <section class="admin-v1-panel"><h2>Riwayat versi</h2>
      <div class="admin-qq-version-history">
      @foreach($quiz->versions()->withCount('items')->orderByDesc('version_number')->get() as $version)
        <p>v{{ $version->version_number }} · {{ $version->status === 'published' ? 'Terbit' : 'Draft' }} · {{ $version->items_count }} soal · {{ $version->seconds_per_question }} detik/soal · {{ $version->title }}</p>
      @endforeach
      </div>
    </section>
  @endif
  @endif
</div>
@endsection
