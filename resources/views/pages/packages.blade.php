@extends('layouts.public')
@section('title','Pilihan paket')
@section('content')
<section class="pkg-public pkg-editorial" aria-labelledby="pkg-title">
  <div class="pkg-editorial-intro"><div class="container">
    <div class="breadcrumbs"><a href="{{ route('home') }}">Beranda</a> / Paket</div>
    <span class="eyebrow">PILIHAN PAKET BELAJAR</span>
    <h1 id="pkg-title">Pilih jalur belajar yang sesuai</h1>
    <p>Kenali manfaat dan cakupan latihan setiap paket sebelum menentukan pilihan.</p>
  </div></div>
  <div class="container pkg-editorial-body">
    @if($current)
    <div class="pkg-account-strip"><div><span>Paket aktif Anda</span><strong>{{ $currentTitle }}</strong></div><a class="text-link" href="{{ route('member.packages.requests.index') }}">Riwayat pengajuan paket →</a></div>
    @endif
    @if($pending)
    <aside class="pkg-pending" aria-labelledby="pkg-pending-title">
      <div><span class="pkg-status pkg-status--pending">Menunggu verifikasi</span><h2 id="pkg-pending-title">Pengajuan paket sedang diproses</h2><p>Referensi: <strong>{{ $pending->reference }}</strong>. Paket aktif Anda belum berubah. Pengajuan baru dapat dibuat setelah proses ini selesai.</p></div>
      <a class="button button-outline" href="{{ \App\Support\PublicReference::url('member.packages.request',$pending) }}">Lihat rincian pengajuan</a>
    </aside>
    @endif
    <div class="pkg-editorial-list">
    @forelse($catalog as $plan)
      @php($version = $plan->publishedVersion)
      @if($version)
      <article class="pkg-offer" aria-labelledby="pkg-offer-{{ \App\Support\PublicReference::value($plan) }}">
        <div class="pkg-offer-main">
          <h2 id="pkg-offer-{{ \App\Support\PublicReference::value($plan) }}">{{ $version->title }}</h2>
          <p class="pkg-offer-summary">{{ $version->summary }}</p>
          @if(count($version->benefits ?? []))<ul class="pkg-benefits">@foreach($version->benefits as $benefit)<li>{{ $benefit }}</li>@endforeach</ul>@endif
          @if($f3Mode && $version->entitlement_terms)
            <div class="pkg-entitlement-list"><h3>Konten khusus yang termasuk</h3><ul>
              <li><strong>{{ count($version->entitlement_terms['qq_ids']) }}</strong> edisi Quiz Kilat</li>
              <li><strong>{{ count($version->entitlement_terms['cat_ids']) }}</strong> edisi CAT / Tryout</li>
              <li><strong>{{ count($version->entitlement_terms['class_ids'] ?? []) }}</strong> kelas</li>
            </ul></div>
          @endif
        </div>
        <div class="pkg-offer-action">
          @if($f3Mode && $version->entitlement_terms)
          <div class="pkg-offer-price"><strong>Rp{{ number_format($version->entitlement_terms['price_idr'],0,',','.') }}</strong><span>{{ $version->entitlement_terms['duration_days'] ? $version->entitlement_terms['duration_days'].' hari akses' : 'Tanpa batas waktu' }}</span></div>
          @endif
          @if(!($current && $current->id === $plan->id))
          <span class="pkg-offer-state">{{ $plan->availability === 'requestable' ? 'Menerima pengajuan' : ($plan->availability === 'planned' ? 'Dalam perencanaan' : 'Pengajuan ditutup') }}</span>
          @endif
        @if($current && $current->id === $plan->id)
          <span class="pkg-current-label">Paket Anda</span>
        @elseif($plan->code === 'FOKUS')
          @if($f3Mode && $version->entitlement_terms && $current && $current->code === 'PEJUANG' && !$pending && $plan->availability === 'planned')
            <form method="POST" action="{{ \App\Support\PublicReference::url('member.packages.request.store',$plan) }}">@csrf
              <label class="pkg-check"><input type="checkbox" name="confirmed" value="1" required> Simulasi QA, tanpa pembayaran.</label>
              <button class="button button-primary" type="submit">Buat quote QA</button>
            </form>
          @elseif($current && $pending && $pending->target_member_plan_id === $plan->id)
            <span class="pkg-muted">Pengajuan paket ini sedang diproses.</span>
          @else<span class="pkg-muted">Belum tersedia untuk pembelian</span>@endif
        @elseif($plan->availability !== 'requestable')
          <span class="pkg-muted">{{ $plan->availability === 'planned' ? 'Belum tersedia untuk pengajuan' : 'Tidak menerima pengajuan baru' }}</span>
        @elseif($current && $pending)
          <span class="pkg-muted">Selesaikan pengajuan sebelumnya</span>
        @elseif($current)
          <form method="POST" action="{{ \App\Support\PublicReference::url('member.packages.request.store', $plan) }}">@csrf
            <label class="pkg-check"><input type="checkbox" name="confirmed" value="1" required> Saya mengerti pengajuan ini belum mengubah paket atau membuktikan pembayaran.</label>
            <button class="button button-primary" type="submit">Ajukan perubahan paket</button>
          </form>
        @elseif(auth()->guest())
          <a class="button button-outline" href="{{ route('login') }}">Masuk untuk mengajukan</a>
        @else
          <span class="pkg-muted">Pengajuan hanya untuk peserta aktif</span>
        @endif
        </div>
      </article>
      @endif
    @empty
      <div class="pkg-empty"><h2>Belum ada informasi paket yang diterbitkan</h2><p>Silakan gunakan latihan contoh yang saat ini tersedia.</p><a class="text-link" href="{{ route('practice.intro') }}">Buka latihan gratis</a></div>
    @endforelse
    </div>
    <section class="pkg-catalog-notes" aria-labelledby="pkg-notes-title"><h2 id="pkg-notes-title">Tentang akses dan pengajuan</h2>
      @if($f3Mode)<p>Konten umum tersedia bagi peserta aktif sesuai kuota dan aturan percobaan. Konten khusus mengikuti manfaat paket aktif. Penjualan belum dibuka.</p>
      @else<p>Kuota Quiz Kilat mengikuti kebijakan paket aktif. Katalog ini tidak otomatis membuka CAT atau Kelas.</p>@endif
      <p>Perubahan paket dikonfirmasi secara manual oleh admin, tanpa checkout otomatis. WhatsApp bukan sistem pembayaran atau bukti verifikasi.</p>
    </section>
  </div>
</section>
@endsection
