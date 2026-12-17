@extends('layouts.admin')
@section('title','Content Studio · Hasil Impor')
@section('content')
<div class="qi-page">
 <div class="admin-v1-heading qi-heading"><div><p class="admin-v1-crumb"><a href="{{ route('questions.import.index') }}">Impor Soal</a> / Hasil</p><h1>Hasil validasi {{ $isZip ? "ZIP+CSV bergambar" : "CSV" }}</h1><p>Batch {{ $batch->id }} · {{ $batch->created_at->format('d M Y H:i') }}</p></div><x-sg.button variant="secondary" :href="route('questions.import.index')">Impor baru</x-sg.button></div>
 <div class="qi-summary-grid" aria-label="Ringkasan validasi"><div class="qi-metric"><span>Total record</span><strong>{{ $preview['total'] }}</strong></div><div class="qi-metric qi-metric-good"><span><svg class="qi-icon" aria-hidden="true"><use href="#ic-check"></use></svg> Valid</span><strong>{{ $preview['valid'] }}</strong></div><div class="qi-metric @if($preview['invalid']) qi-metric-bad @endif"><span><svg class="qi-icon" aria-hidden="true"><use href="#ic-alert-circle"></use></svg> Invalid</span><strong>{{ $preview['invalid'] }}</strong></div></div>
 <section class="admin-v1-panel qi-panel" aria-labelledby="qi-status-title">
  <div class="qi-section-heading"><div><h2 id="qi-status-title">Status batch: <span class="qi-status qi-status-{{ $batch->status }}">{{ ['ready'=>'Siap dikonfirmasi','invalid'=>'Perlu perbaikan','failed'=>'Gagal diproses','expired'=>'Kedaluwarsa','committed'=>'Tersimpan'][$batch->status] ?? $batch->status }}</span></h2><p>Ukuran: {{ number_format($batch->byte_count,0,',','.') }} byte · Tenggat: {{ $batch->expires_at->format('d M Y H:i') }}</p></div></div>
  @if($batch->status === 'committed')
  @if($isZip)
  <p><x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('questions.qc.index')">Lanjut ke QC Workspace</x-sg.button></p>
  @endif
  <div class="qi-callout qi-callout-success" role="status"><svg class="qi-icon" aria-hidden="true"><use href="#ic-check"></use></svg><span><strong>Berhasil:</strong> {{ $batch->result['count'] ?? 0 }} soal tersimpan sebagai draft. Tidak ada publish atau assignment otomatis.</span></div>
  @elseif($batch->expires_at->isPast())<div class="qi-callout qi-callout-danger" role="alert"><svg class="qi-icon" aria-hidden="true"><use href="#ic-alert-circle"></use></svg><span>Batch telah kedaluwarsa. Unggah kembali CSV yang sudah diperbaiki.</span></div>
  @elseif($preview['invalid'])<div class="qi-callout qi-callout-danger" role="alert"><svg class="qi-icon" aria-hidden="true"><use href="#ic-alert-circle"></use></svg><span><strong>{{ $preview['invalid'] }} record invalid.</strong> Konfirmasi tidak tersedia. Perbaiki file dan unggah ulang seluruh batch; tidak ada soal disimpan parsial.</span></div>
  @else<div class="qi-callout qi-callout-success" role="status"><svg class="qi-icon" aria-hidden="true"><use href="#ic-check"></use></svg><span><strong>Seluruh record valid saat preview.</strong> Kode dan referensi diperiksa kembali sebelum commit.</span></div>@endif
  @error('batch')<p class="qi-callout qi-callout-danger" role="alert">{{ $message }}</p>@enderror
  <div class="qi-status-actions">
  @if($canConfirm)<form method="POST" action="{{ route('questions.import.confirm',$batch->id) }}" class="qi-confirm-form">@csrf <label><input type="checkbox" name="confirmed_import" value="1" required> Saya telah memeriksa {{ $batch->row_count }} soal dan menyetujui penyimpanan seluruhnya sebagai draft.</label><x-sg.button variant="primary" type="submit"><svg class="qi-icon" aria-hidden="true"><use href="#ic-check"></use></svg> Konfirmasi impor seluruh batch</x-sg.button></form>@endif
  @if(in_array($batch->status,['ready','invalid','failed','expired'],true))<x-sg.button variant="destructive" :compact="true" type="button" data-f5-dialog-open="discard-import-detail">Buang batch ini</x-sg.button><dialog id="discard-import-detail" class="f5-dialog" aria-labelledby="discard-import-detail-title"><div class="f5-dialog-head"><h2 id="discard-import-detail-title">Buang batch ini</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div><form method="POST" action="{{ route('questions.import.discard',$batch->id) }}">@csrf @method('DELETE')<p>Batch belum committed ini akan disembunyikan dari daftar dan berkas privatnya dihapus. Soal bank dan histori tidak tersentuh.</p><label><input type="checkbox" name="confirmed_discard" value="1" required> Ya, buang batch ini</label><x-sg.button variant="destructive" type="submit">Buang batch</x-sg.button><x-sg.button variant="secondary" type="button" data-f5-dialog-close>Batal</x-sg.button></form></dialog>@endif
  </div>
 </section>
 <section class="admin-v1-panel qi-panel" aria-labelledby="qi-errors-title">
  <div class="qi-section-heading"><div><h2 id="qi-errors-title">Kesalahan per record</h2><p>{{ $preview['invalid'] }} record dengan masalah. Unduh laporan atau salin semua pesan untuk koreksi cepat.</p></div>
   @if(count($preview['errors'])>0)<div class="qi-tool-actions"><x-sg.button variant="secondary" type="button" data-qi-copy-errors><svg class="qi-icon" aria-hidden="true"><use href="#ic-clipboard"></use></svg> Salin kesalahan</x-sg.button><x-sg.button variant="secondary" :href="route('questions.import.errors',$batch->id)">Unduh CSV error</x-sg.button></div>@endif</div>
  @if(count($preview['errors'])>0)<pre id="qi-copy-errors-data" hidden>@foreach($preview['errors'] as $error)Record {{ $error['record'] }}, baris {{ $error['line'] }}, kode {{ $error['code'] }}: {{ implode('; ', $error['messages']) }}
@endforeach</pre><p class="qi-copy-result" data-qi-copy-result role="status" aria-live="polite"></p>@endif
  <div class="table-scroll" tabindex="0" aria-label="Kesalahan per record"><table class="data-table admin-v1-table qi-table"><thead><tr><th>Record</th><th>Baris sumber</th><th>Kode</th><th>Masalah</th></tr></thead><tbody>
  @forelse(collect($preview['errors'])->forPage(max(1,(int) request()->query('page',1)),30) as $error)<tr><td>{{ $error['record'] }}</td><td>{{ $error['line'] }}</td><td>{{ $error['code'] }}</td><td><ul class="qi-error-list">@foreach($error['messages'] as $message)<li>{{ $message }}</li>@endforeach</ul></td></tr>
  @empty
<tr><td colspan="4" class="qi-empty">Tidak ditemukan kesalahan pada batch ini.</td></tr>
@endforelse
</tbody></table></div>
  @if(count($preview['errors'])>30)<nav class="qi-pagination" aria-label="Halaman kesalahan">Halaman {{ max(1,(int) request()->query('page',1)) }} dari {{ (int) ceil(count($preview['errors'])/30) }} @if((int)request()->query('page',1)>1)<a href="{{ route('questions.import.show', ['batch'=>$batch->id,'page'=>(int)request()->query('page',1)-1]) }}">Sebelumnya</a>@endif @if((int)request()->query('page',1)<ceil(count($preview['errors'])/30))<a href="{{ route('questions.import.show', ['batch'=>$batch->id,'page'=>(int)request()->query('page',1)+1]) }}">Berikutnya</a>@endif</nav>@endif
 </section>
 <section class="admin-v1-panel qi-panel" aria-labelledby="qi-preview-title"><div class="qi-section-heading"><div><h2 id="qi-preview-title">Pratinjau soal</h2><p>Menampilkan maksimal 30 record pertama. Tidak ada soal dibuat pada tahap ini.</p></div></div>
  <div class="table-scroll" tabindex="0" aria-label="Pratinjau soal"><table class="data-table admin-v1-table qi-table"><thead><tr><th>Record</th><th>Baris</th><th>Kode</th><th>Pertanyaan</th><th>Validasi</th></tr></thead><tbody>
  @forelse(collect($preview['items'])->take(30) as $item)<tr><td>{{ $item['record'] }}</td><td>{{ $item['line'] }}</td><td>{{ $item['code'] }}</td><td>{{ $item['body'] ?: '(media gambar)' }}
  @if($isZip)
  @foreach($item['media'] ?? [] as $media)
   <figure class="qi-media-preview"><img src="{{ route('questions.import.media-preview',[$batch->id,$media['index']]) }}" alt="{{ $media['alt_text'] ?: 'Gambar soal untuk tinjauan' }}" loading="lazy"><figcaption>{{ $media['slot'] }} · {{ $media['alt_text'] }} · Hak: belum diverifikasi</figcaption></figure>
  @endforeach
  @endif
  </td><td><span class="qi-status {{ $item['valid'] ? 'qi-status-ready' : 'qi-status-invalid' }}">{{ $item['valid'] ? 'Valid' : 'Invalid' }}</span></td></tr>
  @empty
<tr><td colspan="5" class="qi-empty">Pratinjau tidak tersedia.</td></tr>
@endforelse
</tbody></table></div>
 </section>
</div>
@endsection
