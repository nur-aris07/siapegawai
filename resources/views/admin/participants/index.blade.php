@extends('layouts.admin')
@section('title','Direktori Peserta')
@section('content')
<div class="admin-v1-heading"><div><p class="admin-v1-crumb">Operasional / Peserta</p><h1>Direktori peserta</h1><p>Lihat status akun dan riwayat aktivitas dasar. Pendaftaran gratis aktif otomatis.</p></div>
@if(auth()->user()->role === 'superadmin')<x-sg.button variant="primary" :href="route('admin.participants.create')" data-f5-dialog-open="invite-participant">+ Tambah peserta</x-sg.button>@endif</div>
@if(auth()->user()->role==='superadmin')
<x-sg.action-link :href="route('registration.index')" :arrow="true">Riwayat registrasi historis</x-sg.action-link>
<x-sg.action-link :href="route('admin.administrators.index')" :arrow="true">Administrator</x-sg.action-link>
@endif
<div class="admin-v1-metrics"><div><strong>{{ $totalParticipants }}</strong><span>Total peserta</span></div><div><strong>{{ $activeParticipants }}</strong><span>Akun aktif</span></div><div><strong>{{ $suspendedParticipants }}</strong><span>Akun ditangguhkan</span></div></div>
<section class="admin-v1-panel">
 <div class="admin-v1-panel-top"><div><h2>Daftar akun</h2><p>Hanya akun peserta. Akun administrator tidak ditampilkan dalam tabel ini.</p></div></div>
 <div class="admin-v1-filters" data-participants-table data-url="{{ route('admin.participants.index') }}">
  <label class="admin-v1-field" for="participants-search">Nama atau email<input id="participants-search" type="search" autocomplete="off" placeholder="Cari peserta"></label>
  <label class="admin-v1-field" for="participants-status">Status<select id="participants-status"><option value="">Semua status</option><option value="pending">Menunggu</option><option value="active">Aktif</option><option value="suspended">Ditangguhkan</option><option value="rejected">Ditolak</option></select></label>
  <x-sg.button variant="secondary" :compact="true" id="participants-refresh" type="button">Muat ulang</x-sg.button>
 </div>
 <div class="table-scroll"><table class="data-table admin-v1-table"><thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Status akun</th><th scope="col">Dibuat</th><th scope="col">Aksi</th></tr></thead><tbody id="participants-rows"><tr><td colspan="5">Memuat akun peserta…</td></tr></tbody></table></div>
 <div class="admin-v1-table-foot"><span id="participants-info" aria-live="polite"></span><div><x-sg.button variant="secondary" :compact="true" type="button" id="participants-prev">Sebelumnya</x-sg.button><x-sg.button variant="secondary" :compact="true" type="button" id="participants-next">Berikutnya</x-sg.button></div></div>
</section>
@if(auth()->user()->role === 'superadmin')
 
<dialog class="f5-dialog" id="invite-participant" aria-labelledby="invite-participant-title" @if($errors->any() && old('_f5_dialog') === 'invite-participant') data-f5-reopen @endif >
<div class="f5-dialog-head"><h2 id="invite-participant-title">Tambah peserta</h2><x-sg.button variant="secondary" :compact="true" type="button" data-f5-dialog-close>Tutup</x-sg.button></div>
 @if($errors->any()) @include('components.form-errors') @endif
<p>Undang peserta dengan akun gratis. Akun menunggu onboarding; peserta menetapkan kata sandi sendiri.</p>
@include('admin.participants.invite-form',['inDialog'=>true])
</dialog>
@endif
@endsection
