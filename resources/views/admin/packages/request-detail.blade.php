@extends('layouts.admin')
@section('title','Rincian pengajuan paket')
@section('content')
<div class="f5-admin-detail f5-package-request">
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Peserta & Registrasi / <a href="{{ \App\Support\PublicReference::url('admin.packages.requests') }}">Pengajuan Paket</a></p><h1>Rincian pengajuan</h1><p>{{ $upgrade->reference }}</p></div></div>
<div class="pkg-detail-stack f5-detail-grid f5-detail-60">
<section class="admin-v1-panel pkg-detail-panel"><div class="pkg-request-summary"><div><h2>Snapshot pengajuan</h2><strong>{{ $upgrade->targetVersion->title }}</strong><p class="pkg-muted">Versi {{ $upgrade->targetVersion->version_no }}</p></div><span class="pkg-status pkg-status--{{ $upgrade->status }}">{{ ['pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak'][$upgrade->status]??'Tidak dikenal' }}</span></div>
@if($upgrade->quote_terms)<div class="pkg-amount-summary"><span>Nominal quote QA</span><strong>Rp{{ number_format($upgrade->quote_terms['price_idr'],0,',','.') }}</strong><p>{{ $upgrade->quote_terms['duration_days'] }} hari · {{ count($upgrade->quote_terms['qq_ids']) }} QQ · {{ count($upgrade->quote_terms['cat_ids']) }} CAT · Simulasi, tidak ada pembayaran.</p></div>@endif
<dl class="pkg-request-facts"><div><dt>Peserta</dt><dd>{{ $upgrade->participant->name }}<small>{{ $upgrade->participant->email }}</small></dd></div><div><dt>Paket asal</dt><dd>{{ $upgrade->sourcePlan->code==='PEJUANG' && $upgrade->quote_terms ? 'Akses Dasar' : $upgrade->sourcePlan->name }}</dd></div><div><dt>Diajukan</dt><dd>{{ $upgrade->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>@if($upgrade->quote_terms && $upgrade->status==='pending')<div><dt>Batas konfirmasi quote (bukan masa aktif)</dt><dd>{{ $upgrade->quote_expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div>@endif @if($upgrade->processed_at)<div><dt>Diproses</dt><dd>{{ $upgrade->processed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</dd></div><div><dt>Hasil verifikasi</dt><dd>{{ $upgrade->admin_reason }}</dd></div>@endif</dl>
@if($upgrade->quote_terms) @include('member.packages.access-period') @endif
@if($upgrade->targetPlan->published_version_id !== $upgrade->target_published_version_id)<p class="pkg-notice">Versi yang dipilih peserta berbeda dari versi terbaru. Tinjau isi pengajuan sebelum memproses.</p>@endif
</section>
@if($upgrade->status === 'pending')<section class="admin-v1-panel pkg-detail-panel"><h2>Verifikasi dan keputusan</h2><form method="POST" action="{{ \App\Support\PublicReference::url('admin.packages.requests.decide',$upgrade) }}" class="pkg-decision">@csrf
  <label>Keputusan<select name="decision" required><option value="">Pilih tindakan</option><option value="completed">Tandai selesai &amp; tetapkan paket</option><option value="rejected">Tolak pengajuan</option></select></label>
  @if($upgrade->quote_terms)
  <label>Metode pembayaran (simulasi QA)<input name="payment_method" maxlength="80" value="{{ old('payment_method') }}" placeholder="Contoh: Transfer bank atau e-wallet"></label>
  <p class="pkg-hint">Wajib jika disetujui. Nominal mengikuti quote; jangan masukkan nomor rekening, kartu, PIN atau informasi rahasia.</p>
  @endif
  <label>Alasan dan hasil verifikasi manual<textarea name="reason" minlength="12" maxlength="500" rows="3" required>{{ old('reason') }}</textarea></label>
  <label class="pkg-check"><input type="checkbox" name="manual_verified" value="1"> {{ $upgrade->quote_terms ? 'Untuk keputusan selesai: saya telah memeriksa quote QA, tanpa pembayaran.' : 'Untuk keputusan selesai: saya telah memverifikasi kesepakatan dan pembayaran di luar sistem' }}</label>
  <label class="pkg-check"><input type="checkbox" name="confirmed" value="1" required> Konfirmasi eksekusi keputusan</label>
  <x-sg.button variant="primary" type="submit">Proses keputusan</x-sg.button>
</form></section>@endif

@if(app(\App\Services\MemberEntitlementService::class)->enabled() && $upgrade->status==='completed' && $upgrade->payment_confirmation)
<section class="admin-v1-panel pkg-detail-panel pkg-receipt-panel"><div class="pkg-request-summary"><div><h2>Konfirmasi pembayaran QA tersedia</h2><p class="pkg-muted">Dokumen simulasi · bukan bukti pembayaran nyata</p></div><span class="pkg-status pkg-status--completed">Terverifikasi QA</span></div><dl class="pkg-request-facts"><div><dt>Metode pembayaran</dt><dd>{{ $upgrade->payment_confirmation['method'] }}</dd></div><div><dt>Status email</dt><dd>{{ ['simulated'=>'Simulasi berhasil (tidak dikirim)','pending'=>'Menunggu simulasi','failed'=>'Simulasi gagal'][$upgrade->receipt_email_status] ?? 'Belum diproses' }}</dd></div></dl><div class="pkg-receipt-action"><div><strong>Dokumen konfirmasi</strong><p>PDF · siap dibagikan melalui WhatsApp setelah diunduh.</p></div><x-sg.button variant="primary" :href="\App\Support\PublicReference::url('admin.packages.requests.receipt',$upgrade)">Unduh konfirmasi pembayaran (PDF)</x-sg.button></div></section>
@endif
</div>
</div>
@endsection
