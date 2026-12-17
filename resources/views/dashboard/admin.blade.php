@extends('layouts.admin')
@section('title','Ringkasan Operasional')
@section('content')
<div class="f5-admin-dashboard">
<div class="admin-v1-heading f5-dashboard-heading"><div><p class="admin-v1-crumb">Administrasi / Ringkasan</p><h1>Ringkasan operasional</h1><p>Prioritas pekerjaan dan konten berdasarkan data aplikasi.</p></div></div>
<div class="admin-v1-metrics admin-v1-dashboard-metrics {{ $pendingPackageCount !== null ? 'f5-four-metrics' : '' }}" aria-label="Data operasional saat ini">
<div><strong>{{ $pendingCount }}</strong><span>Registrasi menunggu keputusan</span></div>
<div><strong>{{ $draftQuestions }}</strong><span>Soal draft</span></div>
<div><strong>{{ $publishedQuestions }}</strong><span>Soal diterbitkan</span></div>
@if($pendingPackageCount !== null)<div><strong>{{ $pendingPackageCount }}</strong><span>Pengajuan paket menunggu</span></div>@endif
</div>
<div class="admin-v1-dashboard-panels f5-admin-task-list">
  <section class="admin-v1-panel"><div class="admin-v1-panel-top"><div><h2>Registrasi peserta</h2><p>Periksa referensi dan bukti konfirmasi manual sebelum mengaktifkan akun.</p></div></div><x-sg.action-link :arrow="true" :href="route('registration.index')" class="admin-v1-inline-link">Tinjau daftar registrasi</x-sg.action-link></section>
  <section class="admin-v1-panel"><div class="admin-v1-panel-top"><div><h2>Bank soal produksi</h2><p>Susun soal, periksa pembahasan, lalu terbitkan versi yang telah direview.</p></div></div><x-sg.action-link :arrow="true" :href="route('questions.admin.index')" class="admin-v1-inline-link">Kelola bank soal</x-sg.action-link></section>
</div>
<div class="admin-v1-dashboard-panels admin-v1-second-panels f5-admin-task-list">
  <section class="admin-v1-panel"><h2>Kategori & topik</h2><p>Atur jalur materi TWK, TIU, TKP dan SKB.</p><x-sg.action-link :arrow="true" :href="route('subjects.admin.index')" class="admin-v1-inline-link">Kelola kategori materi</x-sg.action-link></section>
  <section class="admin-v1-panel"><h2>Template tryout</h2><p>Pilih dan kunci versi soal untuk paket ujian. Peserta aktif dapat mengerjakan template yang diterbitkan; hasil terekam otomatis di sistem.</p><x-sg.action-link :arrow="true" :href="route('tryouts.admin.index')" class="admin-v1-inline-link">Susun template tryout</x-sg.action-link></section>
</div>
<div class="admin-v1-dashboard-panels f5-admin-bottom">
@if($pendingPackageCount !== null)
<section class="admin-v1-panel admin-v1-dashboard-requests {{ $pendingPackageCount > 0 ? 'f5-active-queue' : '' }}"><h2>Pengajuan paket</h2><p><strong>{{ $pendingPackageCount }}</strong> menunggu keputusan. Verifikasi pembayaran dilakukan di luar aplikasi.</p><x-sg.action-link :arrow="true" :href="\App\Support\PublicReference::url('admin.packages.requests',['status'=>'pending'])" class="admin-v1-inline-link">Tinjau antrean pengajuan</x-sg.action-link></section>
@endif
<section class="admin-v1-panel f5-admin-editorial-links" aria-labelledby="f5-editorial-title"><h2 id="f5-editorial-title">Produksi &amp; pemeriksaan konten</h2><x-sg.action-link :arrow="true" :href="route('questions.import.index')" class="admin-v1-inline-link">Impor Soal (CSV / ZIP)</x-sg.action-link><x-sg.action-link :arrow="true" :href="\App\Support\PublicReference::url('questions.qc.index')" class="admin-v1-inline-link">QC Workspace</x-sg.action-link></section>
</div>
<p class="admin-v1-footnote">Jangan gunakan aplikasi sebagai layanan produksi sebelum kontrol keamanan rilis terpenuhi.</p>
</div>
@endsection
