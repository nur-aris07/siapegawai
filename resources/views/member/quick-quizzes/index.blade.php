@extends('layouts.workspace')
@section('title','Quiz Kilat')
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">LATIHAN CEPAT</span><h1>Quiz Kilat</h1><p>Quiz terbit dengan waktu per soal. Jawaban dikunci saat dipilih atau ketika waktunya habis.</p></div></div>
@include('components.form-errors')
@include('member.quick-quizzes.partials.quota')
<nav class="qq-analytics-page-links qq-analytics-entry-links" aria-label="Navigasi hasil Quiz Kilat">
    @unless(config('pilot.mode'))
    <x-sg.button variant="secondary" :href="route('member.quick-quizzes.analytics')">Analisis Quiz Kilat →</x-sg.button>
    @endunless
    <x-sg.button variant="secondary" :href="route('member.quick-quizzes.history')">Lihat riwayat Quiz Kilat →</x-sg.button>
</nav>
@if($active)
<x-member.active-session-band heading-id="qq-active-title">
    <x-member.active-session-row :title="$active->version?->title ?? 'Quiz Kilat'" :meta="'v'.$active->version?->version_number" note="Membuka sesi yang sama tidak memotong kuota lagi." :href="\App\Support\PublicReference::url('member.quick-quizzes.take',$active)" />
</x-member.active-session-band>
@endif
@include('member.partials.catalog-groups',['catalogRow'=>'member.quick-quizzes.catalog-row'])
<p class="member-disclaimer">Skor Quiz Kilat adalah persentase jawaban benar, bukan skor CAT resmi. Pemakaian kuota berlaku bersama untuk seluruh judul.</p>
@endsection
