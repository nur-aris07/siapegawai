@extends('layouts.admin')
@section('title','Kelola Soal '.$question->code)
@section('content')
@php
    $activeVersion = $question->currentVersion;
    $pendingDraft = $version?->review_status === 'draft' ? $version : null;
@endphp
<div class="admin-v1-heading">
  <div>
    <p class="admin-v1-crumb"><a href="{{ route('questions.admin.index') }}">Bank soal</a> / {{ $question->code }}</p>
    <h1>Kelola soal {{ $question->code }}</h1>
    @if($question->status === 'archived')
      <p>Soal diarsipkan · Riwayat versi tetap tersimpan.</p>
    @elseif($activeVersion && $pendingDraft)
      <p><strong>Terbit v{{ $activeVersion->version_number }}</strong> · <strong>Draft revisi v{{ $pendingDraft->version_number }}</strong> belum diterbitkan.</p>
    @elseif($activeVersion)
      <p><strong>Terbit v{{ $activeVersion->version_number }}</strong> · Tidak ada draft revisi yang menunggu publikasi.</p>
    @else
      <p>Belum diterbitkan · Draft v{{ $pendingDraft?->version_number ?? '—' }}.</p>
    @endif
  </div>
</div>
@if($question->status === 'archived')
  <section class="admin-v1-panel"><h2>Soal diarsipkan</h2><p>Konten tersimpan untuk audit. Soal arsip tidak dapat diedit atau diterbitkan.</p><div class="admin-v1-text-block">{{ $version?->body }}</div></section>
@else
  @include('questions.admin.form', ['action'=>\App\Support\PublicReference::url('questions.admin.update',$question), 'method'=>'PUT'])
  @if(!$pendingDraft && $activeVersion)
    {{-- C-03: one editor/composer only; the published snapshot is in the preview tab above. --}}
    <section class="admin-v1-panel fig-editor-start-revision">
      <h2>Mulai revisi dengan gambar</h2>
      <p>Sebelum menambah atau mengganti gambar, buat draft revisi. Salinan media mendapat object key privat baru; versi aktif tidak diubah.</p>
      <form method="POST" action="{{ \App\Support\PublicReference::url('questions.admin.start-revision',$question) }}">@csrf
        <input type="hidden" name="edit_token" value="{{ $editToken }}">
        <x-sg.button variant="secondary" type="submit">Mulai draft revisi</x-sg.button>
      </form>
    </section>
  @endif
  <div class="admin-v1-decision-grid">
    <section class="admin-v1-panel">
      <h2>Review dan terbitkan</h2>
      <p>Publikasi dilakukan terpisah dari penyimpanan draft. Periksa pertanyaan, pilihan, kunci, serta pembahasan sebelum menerbitkan.</p>
      @if($pendingDraft)
        @if($activeVersion)
          <p class="admin-v1-muted">Versi {{ $activeVersion->version_number }} masih aktif. Menerbitkan revisi akan menggantikan versi aktif dengan versi {{ $pendingDraft->version_number }}. Jika isi draft sama persis dengan versi aktif, sistem akan menolak publikasi duplikat. Gunakan Batalkan draft revisi bila perubahan tidak diperlukan.</p>
        @endif
        @if($pendingDraft->media->isNotEmpty())
          <p class="fig-editor-lock" role="status">Publikasi soal bergambar masih terkunci di runtime normal sampai FIG-P3/P4. Draft dan preview admin tetap tersedia.</p>
        @endif
        <form method="POST" action="{{ \App\Support\PublicReference::url('questions.admin.publish',$question) }}" class="admin-v1-action-form">@csrf
          <input type="hidden" name="edit_token" value="{{ $editToken }}">
          <label class="check-line"><input type="checkbox" name="confirmed_review" value="1" required><span>Saya sudah memeriksa kunci dan pembahasan soal ini.</span></label>
          <x-sg.button variant="primary" :compact="true" type="submit">{{ $activeVersion ? 'Terbitkan revisi v'.$pendingDraft->version_number : 'Terbitkan versi '.$pendingDraft->version_number }}</x-sg.button>
        </form>
        @if($activeVersion)
          <x-sg.button variant="destructive" :compact="true" type="button" data-f5-dialog-open="discard-question-draft">Batalkan draft revisi v{{ $pendingDraft->version_number }}</x-sg.button><dialog id="discard-question-draft" class="f5-dialog" aria-labelledby="discard-question-draft-title"><div class="f5-dialog-head"><h2 id="discard-question-draft-title">Batalkan draft revisi v{{ $pendingDraft->version_number }}</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
            <p>Buang draft revisi ini dan kembali menggunakan versi terbit v{{ $activeVersion->version_number }}. Tindakan ini tidak dapat diurungkan; keputusan tetap dicatat pada audit.</p>
            <form method="POST" action="{{ \App\Support\PublicReference::url('questions.admin.discard-draft', $question) }}" class="admin-v1-action-form">
              @csrf
              <input type="hidden" name="edit_token" value="{{ $editToken }}">
              <label class="admin-v1-field">Alasan pembatalan draft (wajib)
                <textarea name="discard_reason" minlength="10" maxlength="500" rows="2" required placeholder="Contoh: Revisi tidak diperlukan karena kunci versi aktif sudah benar">{{ old('discard_reason') }}</textarea>
              </label>
              <label class="check-line"><input type="checkbox" name="confirmed_discard" value="1" required><span>Saya memahami draft v{{ $pendingDraft->version_number }} akan dibuang tanpa mengubah versi terbit.</span></label>
              <x-sg.button variant="destructive" :compact="true" type="submit">Batalkan draft revisi v{{ $pendingDraft->version_number }}</x-sg.button>
            <x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form>
          </dialog>
        @endif
      @else
        <p class="admin-v1-muted">Tidak ada perubahan draft yang belum diterbitkan.</p>
      @endif
    </section>
    <section class="admin-v1-panel"><h2>Arsipkan soal</h2><p>Arsip menghapus soal dari katalog produksi aktif, tetapi tidak menghapus versi atau audit.</p>
      @include('admin.partials.f5-reason-dialog',['dialogId'=>'archive-question','actionLabel'=>'Arsipkan soal','actionUrl'=>\App\Support\PublicReference::url('questions.admin.archive',$question),'consequence'=>'Arsip menghapus soal dari katalog produksi aktif, tetapi tidak menghapus versi atau audit.','reasonName'=>'archive_reason','minReason'=>10])
    </section>
  </div>
@endif
@endsection
