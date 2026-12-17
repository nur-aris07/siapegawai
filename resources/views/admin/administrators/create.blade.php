@extends('layouts.admin')
@section('title','Tambah administrator')
@section('content')
<div class="administrator-narrow"><div class="admin-v1-heading"><div><x-sg.action-link :href="route('admin.administrators.index')">← Semua administrator</x-sg.action-link><h1>Tambah administrator</h1><p>Akun diundang dan belum dapat login sampai pemilik menetapkan password.</p></div></div>
<section class="admin-v1-panel">
@include('admin.administrators.create-form',['inDialog'=>false])
</section></div>
@endsection
