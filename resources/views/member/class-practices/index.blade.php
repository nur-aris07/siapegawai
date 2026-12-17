@extends('layouts.workspace')
@section('title','Latihan Kelas')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">LATIHAN KELAS</span><h1>{{ $class->title }}</h1><p>Kerjakan evaluasi kelas. Hasil tersimpan terpisah dari tryout CAT.</p></div><x-sg.action-link class="text-link" :href="\App\Support\PublicReference::url('member.classes.show',$class)">← Detail kelas</x-sg.action-link></div>
<section class="class-practice-list-section" aria-labelledby="class-practice-list-title">
<h2 id="class-practice-list-title">Latihan tersedia</h2><div class="workspace-lines">
@forelse($practices as $practice)
@php($active = $activeAttempts->get($practice->id))
<article class="workspace-line class-practice-list-item" @if($active) data-active-practice @endif>
    <div><div class="participant-item-title"><h3>{{ $practice->title }}</h3>@if($active)<x-f5-status :value="$active->status" />@endif</div><p>{{ $practice->items_count }} soal · {{ $practice->duration_minutes }} menit · Maks. {{ $practice->max_attempts }} percobaan</p><p>{{ $practice->description }}</p>
    </div>
    <div class="class-practice-actions">
        @if($active)
            <x-sg.button variant="primary" data-class-continue :href="\App\Support\PublicReference::url('member.class-practices.take',[$class,$active])">Lanjutkan sesi →</x-sg.button>
            <x-sg.action-link class="text-link" :href="\App\Support\PublicReference::url('member.class-practices.show',[$class,$practice])">Lihat latihan →</x-sg.action-link>
        @else
            <x-sg.button variant="secondary" :href="\App\Support\PublicReference::url('member.class-practices.show',[$class,$practice])">Lihat latihan</x-sg.button>
        @endif
    </div>
</article>
@empty
<section class="workspace-note"><p>Belum ada latihan terbit di kelas ini.</p></section>
@endforelse
</div>@include('member.partials.pagination',['paginator'=>$practices,'paginationLabel'=>'Halaman latihan'])</section>
<section class="class-practice-history" aria-labelledby="class-practice-history-title">
<h2 id="class-practice-history-title">Riwayat Latihan Kelas</h2>
@if($historyPractice)<p>Latihan: {{ $historyPractice->title }} · <a class="text-link" href="{{ \App\Support\PublicReference::url('member.class-practices.index',$class) }}#class-practice-history-title">Semua latihan</a></p>@endif
@include('member.partials.history-filter',['historyAnchor'=>'#class-practice-history-title'])
<div class="workspace-lines">
@forelse($attempts as $attempt)
    @include('member.class-practices.attempt-row',['showPracticeName'=>true])
@empty
    <p>Belum ada riwayat latihan pada kelas ini.</p>
@endforelse
</div>@include('member.partials.pagination',['paginator'=>$attempts,'paginationAnchor'=>'#class-practice-history-title','paginationLabel'=>'Halaman riwayat latihan'])</section>
<p class="member-disclaimer">Riwayat ini bukan riwayat CAT/Tryout dan tidak mengubah progres materi selesai.</p>
@endsection
