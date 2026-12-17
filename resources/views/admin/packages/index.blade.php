@extends('layouts.admin')
@section('title','Katalog paket')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Operasional / Paket</p><h1>Katalog paket</h1><p>Kelola identitas, revisi terbit, ketersediaan, dan pengajuan peserta.</p></div><x-sg.button variant="primary" id="pkg-create-open" type="button">+ Tambah paket</x-sg.button></div>
<section class="admin-v1-panel pkg-admin-panel" data-pkg-table data-url="{{ route('admin.packages.index') }}">
  <div class="pkg-admin-toolbar"><div><h2>Daftar paket</h2><p>Perubahan draft tidak mengganti versi yang sedang terbit.</p></div>
    <div class="pkg-admin-actions"><x-sg.button variant="secondary" :href="route('admin.packages.ordering')">Atur urutan</x-sg.button><x-sg.action-link :href="\App\Support\PublicReference::url('admin.packages.requests')">Pengajuan paket</x-sg.action-link>
      @if(app(\App\Services\MemberEntitlementService::class)->enabled())<x-sg.action-link :href="\App\Support\PublicReference::url('admin.learning.content-access')">Klasifikasi konten</x-sg.action-link>@endif
      </div></div>
  <div class="pkg-admin-filters"><label for="pkg-search">Cari paket<input id="pkg-search" type="search" placeholder="Cari nama atau kode" autocomplete="off"></label>
    <label for="pkg-size">Tampilkan<select id="pkg-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select></label>
    <x-sg.button variant="secondary" :compact="true" type="button" id="pkg-refresh">Muat ulang</x-sg.button></div>
  <p id="pkg-table-error" role="alert" hidden></p>
  <div class="table-responsive"><table class="data-table admin-v1-table pkg-admin-table" aria-label="Daftar jenis paket">
    <thead><tr><th>Paket</th><th>Kode</th><th>Urutan</th><th>Penawaran</th><th>Versi</th><th>Tindakan</th></tr></thead>
    <tbody id="pkg-rows">@foreach($plans as $plan)<tr><th scope="row">{{ $plan->publishedVersion?->title ?? $plan->name }}</th><td>{{ $plan->code }}</td><td>{{ $plan->tier }}</td><td>{{ $plan->is_archived ? 'Diarsipkan' : match($plan->availability) { 'requestable' => 'Menerima pengajuan', 'closed' => 'Pengajuan ditutup', default => 'Dalam perencanaan' } }}</td><td>{{ $plan->publishedVersion?->version_no ?? 'Draft' }}</td><td><x-sg.action-link :href="\App\Support\PublicReference::url('admin.packages.show',$plan)" class="pkg-manage-link">Kelola</x-sg.action-link></td></tr>@endforeach</tbody>
  </table></div>
  <div class="pkg-admin-footer"><span id="pkg-table-info">{{ $plans->count() }} paket</span><div><x-sg.button variant="secondary" type="button" id="pkg-prev" :disabled="true">Sebelumnya</x-sg.button><x-sg.button variant="secondary" type="button" id="pkg-next" :disabled="true">Berikutnya</x-sg.button></div></div>
</section>
<section class="admin-v1-panel pkg-admin-panel"><div class="pkg-admin-toolbar"><div><h2>Pengajuan terbaru</h2><p>Hanya superadmin dapat menyelesaikan perubahan paket. Quote F3 adalah simulasi QA tanpa pembayaran.</p></div>
  <x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('admin.packages.requests')">Lihat semua pengajuan</x-sg.button></div>
  @forelse($requests as $upgrade)
  <p class="pkg-request-line"><strong>{{ $upgrade->reference }}</strong> · {{ $upgrade->participant->name }} · {{ $upgrade->sourcePlan->name }} → {{ $upgrade->targetVersion->title }} (v{{ $upgrade->targetVersion->version_no }})</p>
  @empty<p>Belum ada pengajuan yang menunggu verifikasi.</p>@endforelse
</section>
<dialog id="pkg-create-dialog" class="pkg-modal" aria-labelledby="pkg-create-title">
  <div class="pkg-modal-head"><div><h2 id="pkg-create-title">Tambah paket</h2><p>Identitas baru dibuat sebagai draft, tidak langsung bisa diajukan.</p></div><x-sg.button variant="secondary" type="button" data-pkg-close> Tutup </x-sg.button></div>
  <form method="POST" action="{{ route('admin.packages.store') }}" class="pkg-modal-content">@csrf
    <label>Kode paket<input name="code" required maxlength="32" pattern="[A-Z][A-Z0-9_]{1,31}" placeholder="PAKET_BARU"></label>
    <label>Nama paket<input name="name" required maxlength="80"></label>
    <label>Jenis<select name="is_paid"><option value="1">Berbayar / manual</option><option value="0">Gratis</option></select></label>
    <p class="pkg-hint">Paket baru otomatis ditambahkan pada urutan terakhir. Gunakan <strong>Atur urutan</strong> untuk mengubah posisi tampil.</p>
    <label>Ringkasan<textarea name="summary" required maxlength="2000" rows="3"></textarea></label>
    <label>Manfaat deskriptif (satu baris per item)<textarea name="benefits" maxlength="2500" rows="4"></textarea></label>
    <p class="pkg-hint">Manfaat ini tidak memberikan privilege otomatis. Kuota QQ dikelola melalui kebijakan paket; CAT dan Kelas tetap menggunakan hak terpisah.</p>
    <div class="pkg-modal-buttons"><x-sg.button variant="primary" type="submit">Buat draft paket</x-sg.button><x-sg.button variant="secondary" type="button" data-pkg-close>Batal</x-sg.button></div>
  </form>
</dialog>
@endsection
