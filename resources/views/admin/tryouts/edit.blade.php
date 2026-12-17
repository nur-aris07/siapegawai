@extends('layouts.admin')
@section('title','Kelola Tryout '.$package->code)
@section('content')
<div class="f5-admin-detail">
<div class="admin-v1-heading"><div><p class="admin-v1-crumb"><a href="{{ route('tryouts.admin.index') }}">Tryout</a> / {{ $package->code }}</p><h1>{{ $package->name }}</h1><p><x-f5-status :value="$package->status" /> · {{ $package->items->count() }} soal · {{ $package->duration_minutes }} menit · Maks. {{ $package->max_attempts }} percobaan.</p></div></div>
@if($package->status==='draft')
  @include('admin.tryouts.form',['action'=>\App\Support\PublicReference::url('tryouts.admin.update',$package),'method'=>'PUT'])
  @include('admin.bulk-assignment.picker',['bulkDomain'=>'cat','bulkTarget'=>$package->id])
  <section class="admin-v1-panel admin-v1-form-panel admin-v1-tryout-decision"><h2>Review dan terbitkan</h2><p>Terbitkan hanya setelah memeriksa urutan, versi soal, durasi, dan batas percobaan. Susunan paket tidak dapat diubah langsung setelah publikasi.</p>
  <form method="POST" action="{{ \App\Support\PublicReference::url('tryouts.admin.publish',$package) }}" class="admin-v1-action-form">@csrf
    <label class="check-line"><input type="checkbox" name="confirmed_review" value="1" required> Saya telah memeriksa susunan dan pengaturan template tryout.</label>
    <x-sg.button variant="primary" :compact="true" type="submit">Terbitkan template</x-sg.button>
  </form></section>
@else
<div class="f5-detail-grid f5-detail-65">
  <section class="admin-v1-panel"><h2>Versi soal yang dikunci</h2><p>Susunan ini tidak dapat diubah setelah publikasi. Revisi bank soal tidak memindahkan versi yang ditampilkan di sini.</p>
  @include('admin.partials.f5-pinned-table')</section>
  <aside class="f5-detail-side"><section class="admin-v1-panel"><h2>Ringkasan template</h2><dl class="f5-metadata"><div><dt>Status</dt><dd><x-f5-status :value="$package->status" /></dd></div><div><dt>Durasi</dt><dd>{{ $package->duration_minutes }} menit</dd></div><div><dt>Maks. percobaan</dt><dd>{{ $package->max_attempts }}</dd></div><div><dt>Jumlah soal</dt><dd>{{ $package->items->count() }}</dd></div></dl></section>
  @if($package->status==='published')<section class="admin-v1-panel"><h2>Pengelolaan status</h2><p>Pengarsipan mempertahankan versi dan riwayat yang sudah ada.</p>
  @include('admin.partials.f5-reason-dialog',['dialogId'=>'archive-tryout','actionLabel'=>'Arsipkan template','actionUrl'=>\App\Support\PublicReference::url('tryouts.admin.archive',$package),'consequence'=>'Pastikan template tidak lagi diperlukan untuk sesi baru. Riwayat tetap utuh.'])</section>@endif</aside>
</div>
@endif
</div>
@endsection
