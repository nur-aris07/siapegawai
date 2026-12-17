@extends('layouts.admin')
@section('title','Latihan Kelas')
@section('content')
<div class="f5-admin-detail">@include('admin.classes.f5-tabs',['activeClassTab'=>'practices'])
<div class="f5-list-heading"><h2>Latihan Kelas</h2><x-sg.button variant="primary" :compact="true" :href="\App\Support\PublicReference::url('admin.class-practices.create',$learningClass)">+ Buat latihan</x-sg.button></div>
<section class="admin-v1-panel"><h2>Daftar latihan</h2><div class="workspace-lines">
@forelse($practices as $practice)
<article class="workspace-line"><div><strong>{{ $practice->title }}</strong><p>{{ ['draft'=>'Draft','published'=>'Terbit','archived'=>'Arsip'][$practice->status] ?? $practice->status }} · {{ $practice->items_count }} soal · {{ $practice->duration_minutes }} menit · Maks. {{ $practice->max_attempts }} percobaan</p></div><x-sg.action-link :href="\App\Support\PublicReference::url('admin.class-practices.edit',[$learningClass,$practice])">{{ $practice->status==='draft'?'Edit':'Rincian' }}</x-sg.action-link></article>
@empty
<p class="admin-v1-muted">Belum ada latihan di kelas ini.</p>
@endforelse
</div></section>
</div>
@endsection
