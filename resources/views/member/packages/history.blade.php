@extends('layouts.workspace')
@section('title','Riwayat pengajuan paket')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">AKUN PESERTA</span><h1>Pengajuan paket</h1><p>Pantau status dan riwayat pengajuan Anda. Pembayaran dilakukan di luar aplikasi melalui komunikasi resmi admin; pengajuan bukan bukti pembayaran.</p></div><a class="button button-outline" href="{{ route('page.paket') }}">Lihat paket</a></div>
<div class="workspace-lines">
@forelse($requests as $upgrade)
<article class="workspace-line pkg-history-line"><div><span class="workspace-label">{{ $upgrade->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · {{ $upgrade->reference }}</span><h2>{{ $upgrade->targetVersion->title }}</h2><p>{{ $upgrade->quote_terms ? 'Rp'.number_format($upgrade->quote_terms['price_idr'],0,',','.').' · '.$upgrade->quote_terms['duration_days'].' hari' : 'Pengajuan manual' }}</p></div><div><span class="pkg-status pkg-status--{{ $upgrade->status }}">{{ match($upgrade->status){'pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak',default=>'Status tidak dikenal'} }}</span><p><a class="text-link" href="{{ \App\Support\PublicReference::url('member.packages.request',$upgrade) }}">Lihat rincian →</a></p></div></article>
@empty<section class="workspace-note"><strong>Belum ada pengajuan</strong><p>Pengajuan yang Anda buat akan tampil di sini.</p></section>@endforelse
</div>{{ $requests->links() }}
@endsection
