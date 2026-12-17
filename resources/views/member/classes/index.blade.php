@extends('layouts.workspace')
@section('title','Kelas saya')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">BELAJAR ANGGOTA</span><h1>Kelas saya</h1><p>{{ $enabled ? 'Kelas umum tersedia bagi peserta aktif. Kelas khusus mengikuti paket atau akses yang diberikan.' : 'Hanya kelas yang aksesnya sudah diberikan oleh pengelola yang muncul di sini.' }}</p></div></div>
<p class="domain-hub-return"><x-sg.action-link class="text-link" :href="route('member.analytics.index')">Lihat Analisis Kemampuan →</x-sg.action-link></p>
@include('components.form-errors')
@if($active->total()>0)
<x-member.active-session-band heading-id="catalog-active-title" section-id="catalog-active">
    @foreach($active as $attempt)
        <x-member.active-session-row :title="$attempt->practice->title" :meta="'Percobaan '.$attempt->attempt_number.' · Latihan Kelas'" :href="\App\Support\PublicReference::url('member.class-practices.take',[$attempt->practice->class_id,$attempt])" />
    @endforeach
    @include('member.partials.pagination',['paginator'=>$active,'paginationAnchor'=>'#catalog-active','paginationLabel'=>'Halaman sesi aktif'])
</x-member.active-session-band>
@endif
@include('member.partials.catalog-groups',['catalogRow'=>'member.classes.catalog-row'])
@if(!$enabled && $catalogAvailable->total()===0 && $catalogTerm==='')<section class="workspace-note"><strong>Belum mengikuti kelas</strong><p>Akun aktif tidak otomatis mendapatkan akses kelas. Pengelola perlu memberikan enrollment terlebih dahulu.</p><x-sg.action-link class="text-link" :href="route('page.kelas')">Lihat informasi kelas publik →</x-sg.action-link></section>@endif
@endsection
