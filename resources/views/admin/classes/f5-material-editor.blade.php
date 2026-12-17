<div class="f5-material-editor">
<x-sg.action-link :href="\App\Support\PublicReference::url('admin.classes.edit',[$learningClass,'tab'=>'materials'])" class="admin-v1-inline-link">← Materi &amp; Bab</x-sg.action-link>
@foreach($materials->where('id',$selectedMaterial->id) as $material)
<div class="f5-detail-grid f5-detail-62 f5-material-grid">
  <div class="f5-detail-side">
    @if($material->status === 'draft')
    <section class="admin-v1-panel"><h2>Konten materi</h2>
<form class="admin-v1-action-form" method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.material.update',[$learningClass,$material]) }}">
        @csrf
        @method('PUT')
        <label class="admin-v1-field">Judul<input name="title" maxlength="160" minlength="3" required value="{{ old('title',$material->title) }}"></label>
        <label class="admin-v1-field">Isi materi<textarea name="content" rows="8" maxlength="20000" minlength="20" required>{{ old('content',$material->content) }}</textarea></label>
        <div class="f5-compact-fields"><label class="admin-v1-field">Urutan<input name="sort_order" type="number" min="0" max="65535" required value="{{ old('sort_order',$material->sort_order) }}"></label>
        <label class="admin-v1-field">Bab (opsional)<select name="chapter_id"><option value="">Tanpa bab</option>@foreach($chapters as $chapter)<option value="{{ \App\Support\PublicReference::value($chapter) }}" @selected((string)old('chapter_id',$material->chapter_id)===(string)$chapter->id)>{{ $chapter->title }}</option>@endforeach</select></label></div>
        <x-sg.button variant="primary" type="submit">Simpan revisi draft</x-sg.button>
      </form>
    </section>
    <section class="admin-v1-panel"><h2>Lampiran draft (PDF &amp; Video)</h2>
@foreach($material->mediaAssets as $media)
      <p class="admin-v1-muted">{{ $media->kind === 'pdf' ? 'PDF privat' : 'Video eksternal' }}: {{ $media->title }}
      @if($media->kind === 'pdf')<a href="{{ \App\Support\PublicReference::url('admin.classes.media.download', [$learningClass, $material, $media]) }}">Unduh PDF</a>@endif
      </p>
    @endforeach
<p class="admin-v1-muted">PDF maksimal 20 MB disimpan di disk privat. Tautan YouTube/Vimeo mengarah ke pihak ketiga dan tidak dapat dibatasi setelah dibuka.</p>
      <form method="POST" enctype="multipart/form-data" class="admin-v1-action-form" action="{{ \App\Support\PublicReference::url('admin.classes.media.pdf',[$learningClass,$material]) }}">@csrf
        <label class="admin-v1-field">Judul PDF<input name="title" minlength="3" maxlength="160" required></label>
        <label class="admin-v1-field">File PDF<span class="f5-file-input"><input type="file" name="pdf" accept=".pdf,application/pdf" required><span class="f5-file-presentation" aria-hidden="true"><span>Pilih file</span><span data-f5-filename>Belum ada file dipilih</span></span></span></label>
        <x-sg.button variant="secondary" :compact="true" type="submit">Unggah PDF privat</x-sg.button>
      </form>
      <form method="POST" class="admin-v1-action-form f5-separated-form" action="{{ \App\Support\PublicReference::url('admin.classes.media.video',[$learningClass,$material]) }}">@csrf
        <label class="admin-v1-field">Judul video<input name="title" minlength="3" maxlength="160" required></label>
        <label class="admin-v1-field">Tautan HTTPS YouTube atau Vimeo<input type="url" name="external_url" maxlength="500" required></label>
        <x-sg.button variant="secondary" :compact="true" type="submit">Tambahkan tautan video</x-sg.button>
      </form>
      @foreach($material->mediaAssets as $media)
      <x-sg.button variant="destructive" :compact="true" type="button" data-f5-dialog-open="remove-material-media-{{ \App\Support\PublicReference::value($media) }}">Hapus lampiran</x-sg.button><dialog id="remove-material-media-{{ \App\Support\PublicReference::value($media) }}" class="f5-dialog" aria-labelledby="remove-material-media-{{ \App\Support\PublicReference::value($media) }}-title"><div class="f5-dialog-head"><h2 id="remove-material-media-{{ \App\Support\PublicReference::value($media) }}-title">Hapus lampiran</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div><p>Lampiran: <strong>{{ $media->title }}</strong></p><form method="POST" class="admin-media-delete" action="{{ \App\Support\PublicReference::url('admin.classes.media.remove',[$learningClass,$material,$media]) }}">@csrf
        <label class="check-line"><input name="confirmed" type="checkbox" value="1" required> Hapus lampiran draft: {{ $media->title }}</label>
        <x-sg.button variant="destructive" :compact="true" type="submit">Hapus lampiran</x-sg.button>
      <x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form></dialog>
      @endforeach
    </section>
    @else
    <section class="admin-v1-panel"><h2>Konten materi</h2><h3>{{ $material->title }}</h3>
@php($revisionDraft = $material->versions->firstWhere('status', 'draft'))
  <div class="admin-material-revision">
    <p class="admin-v1-muted">Revisi versi teks tidak mengubah lampiran PDF/video. Penyelesaian peserta tidak di-reset.</p>
    @if(!$revisionDraft)
      <form method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.material.revision.start',[$learningClass,$material]) }}">@csrf
        <x-sg.button variant="secondary" :compact="true" type="submit">Buat draft revisi</x-sg.button>
      </form>
    @else
      <section class="admin-material-revision-editor">
        <h3>Edit draft revisi v{{ $revisionDraft->version_number }}</h3>
        <form method="POST" class="admin-v1-action-form" action="{{ \App\Support\PublicReference::url('admin.classes.material.revision.update',[$learningClass,$material]) }}">@csrf @method('PUT')
          <label class="admin-v1-field">Judul edisi baru<input name="title" minlength="3" maxlength="160" required value="{{ $revisionDraft->title }}"></label>
          <label class="admin-v1-field">Isi edisi baru<textarea name="content" rows="8" minlength="20" maxlength="20000" required>{{ $revisionDraft->content }}</textarea></label>
          <label class="admin-v1-field">Urutan<input type="number" name="sort_order" min="0" max="65535" required value="{{ $revisionDraft->sort_order }}"></label>
          <label class="admin-v1-field">Bab<select name="chapter_id"><option value="">Tanpa bab</option>@foreach($chapters as $chapter)<option value="{{ \App\Support\PublicReference::value($chapter) }}" @selected((string)$revisionDraft->chapter_id === (string)$chapter->id)>{{ $chapter->title }}</option>@endforeach</select></label>
          <x-sg.button variant="primary" type="submit">Simpan draft revisi</x-sg.button>
        </form>
        <form class="admin-v1-action-form" method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.material.revision.publish',[$learningClass,$material]) }}">@csrf
          <label class="admin-v1-field">Alasan terbit revisi<textarea name="reason" rows="2" minlength="12" maxlength="500" required></textarea></label>
          <label class="check-line"><input name="confirmed" type="checkbox" value="1" required> Saya sudah meninjau isi edisi baru. Progres lama tidak akan dihapus.</label>
          <x-sg.button variant="primary" :compact="true" type="submit">Terbitkan revisi v{{ $revisionDraft->version_number }}</x-sg.button>
        </form>
      </section>
    @endif
    @if($material->versions->isNotEmpty())
      <details class="admin-material-revision-history">
        <summary>Riwayat edisi ({{ $material->versions->where('status','published')->count() }} terbit)</summary>
        <ol class="admin-material-version-list">
          @foreach($material->versions->where('status','published') as $version)
          <li><strong>v{{ $version->version_number }} — {{ $version->title }}</strong>
            <span class="admin-v1-muted"> · {{ $version->published_at?->format('d M Y H:i') ?? 'Terbit' }}</span>
            <details><summary>Lihat teks historis</summary><p class="admin-material-version-content">{{ $version->content }}</p></details>
          </li>
          @endforeach
        </ol>
      </details>
    @endif
  </div>
    </section>
    @endif
  </div>
  <aside class="f5-detail-side f5-material-status">
    <section class="admin-v1-panel"><h2>Status &amp; publikasi</h2>
      <dl class="f5-metadata-list">
        <div><dt>Status</dt><dd><x-f5-status :value="$material->status" /></dd></div>
        <div><dt>Bab</dt><dd>{{ $material->chapter?->title ?? 'Tanpa bab' }}</dd></div>
        <div><dt>Urutan</dt><dd>{{ $material->sort_order }}</dd></div>
        <div><dt>Lampiran</dt><dd>{{ $material->mediaAssets->count() }}</dd></div>
      </dl>
      @if($material->status === 'draft')
      <p class="admin-v1-muted">Simpan revisi terlebih dahulu. Publikasi membuka materi sesuai akses kelas.</p>
      <x-sg.button variant="secondary" type="button" data-f5-dialog-open="publish-material">Terbitkan materi</x-sg.button>
      <dialog class="f5-dialog" id="publish-material" aria-labelledby="publish-material-title">
        <h2 id="publish-material-title">Terbitkan materi?</h2>
        <p>Pastikan konten dan lampiran draft sudah disimpan dan ditinjau.</p>
        <form method="POST" action="{{ \App\Support\PublicReference::url('admin.classes.material.publish',[$learningClass,$material]) }}">@csrf
          <div class="f5-dialog-actions"><x-sg.button variant="primary" type="submit">Terbitkan materi</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></div>
        </form>
      </dialog>
      @else
      <p class="admin-v1-muted">Edisi v{{ max(1,$material->published_version_number) }} · Materi telah terbit.</p>
@foreach($material->mediaAssets as $media)
      <p class="admin-v1-muted">{{ $media->kind === 'pdf' ? 'PDF privat' : 'Video eksternal' }}: {{ $media->title }}
      @if($media->kind === 'pdf')<a href="{{ \App\Support\PublicReference::url('admin.classes.media.download', [$learningClass, $material, $media]) }}">Unduh PDF</a>@endif
      </p>
    @endforeach
      @endif
    </section>
  </aside>
</div>
@endforeach
</div>
