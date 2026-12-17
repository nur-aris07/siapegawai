@extends('layouts.workspace')
@section('title','Pengajuan paket')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">AKUN PESERTA</span><h1>Pengajuan perubahan paket</h1><p>Informasi ini hanya dapat diakses oleh pemilik pengajuan.</p></div></div>
<p><a class="text-link" href="{{ route('member.packages.requests.index') }}">← Semua pengajuan</a></p>
<section class="pkg-member-request"><div class="pkg-request-summary"><div><span class="workspace-label">REFERENSI PENGAJUAN</span><h2>{{ $upgrade->targetVersion->title }}</h2><p>{{ $upgrade->reference }}</p></div><span class="pkg-status pkg-status--{{ $upgrade->status }}">{{ $upgrade->status === 'pending' ? 'Menunggu verifikasi manual' : ($upgrade->status === 'completed' ? 'Selesai' : 'Ditolak') }}</span></div>
  <p><strong>Diajukan:</strong> {{ $upgrade->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
  @if($upgrade->processed_at)<p><strong>Diproses:</strong> {{ $upgrade->processed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>@endif
  <p><strong>Paket asal:</strong> {{ $upgrade->sourcePlan->code==='PEJUANG' && $upgrade->quote_terms ? 'Akses Dasar' : $upgrade->sourcePlan->name }}</p>
  <p><strong>Paket tujuan:</strong> {{ $upgrade->targetVersion->title }} (versi {{ $upgrade->targetVersion->version_no }})</p>
  @if($upgrade->quote_terms)
  <p><strong>Quote QA:</strong> Rp{{ number_format($upgrade->quote_terms['price_idr'],0,',','.') }} · {{ $upgrade->quote_terms['duration_days'] }} hari</p>
  @include('member.packages.access-period')
  @if($upgrade->status==='pending')<p><strong>Batas konfirmasi quote:</strong> {{ $upgrade->quote_expires_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB. Ini bukan tanggal berakhir paket.</p>@endif
  <p>Tidak ada pembayaran atau komunikasi eksternal.</p>
  @else
  <p>Permintaan dan komunikasi WhatsApp tidak mengubah hak akses secara otomatis. Admin akan memproses setelah verifikasi manual.</p>
  @endif
  @if($upgrade->status==='pending' && $upgrade->quote_terms)
  <div class="pkg-notice"><strong>Langkah berikutnya: hubungi admin melalui WhatsApp</strong><p>Admin memberikan petunjuk pembayaran dan menerima konfirmasi secara manual di luar SIAPEGAWAI. Setelah verifikasi, status pengajuan akan diperbarui.</p><details><summary>Pratinjau pesan WhatsApp (simulasi QA)</summary><p>{{ $whatsappMessage }}</p></details><p>Mode QA: tombol menuju WhatsApp nyata tidak diaktifkan.</p></div>
  @endif
  @if(app(\App\Services\MemberEntitlementService::class)->enabled() && $upgrade->status==='completed' && $upgrade->payment_confirmation)
  <div class="pkg-notice"><strong>Konfirmasi pembayaran QA tersedia</strong><p>Metode: {{ $upgrade->payment_confirmation['method'] }}. Dokumen simulasi, bukan bukti transaksi nyata.</p><a class="button button-outline" href="{{ \App\Support\PublicReference::url('member.packages.request.receipt',$upgrade) }}">Unduh konfirmasi pembayaran (PDF)</a></div>
  @endif
  @if($upgrade->status === 'pending' && $whatsappUrl)
    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer" class="button button-primary">Tanyakan status pengajuan via WhatsApp resmi</a>
  @elseif($upgrade->status === 'pending' && !$upgrade->quote_terms)
    <p class="pkg-notice">Nomor WhatsApp resmi belum terkonfigurasi. Pengajuan tetap tercatat, tetapi jangan mengirim dokumen pribadi melalui kanal yang tidak terverifikasi.</p>
  @endif
  <p><a class="text-link" href="{{ route('page.paket') }}">Kembali ke katalog paket</a></p>
</section>
@endsection
