@extends('layouts.workspace')
@section('title','Riwayat Quiz Kilat')
@section('content')
<div class="workspace-heading"><div><a class="task-back" href="{{ route('member.quick-quizzes.index') }}">← Quiz Kilat</a><h1>Riwayat Quiz Kilat</h1><p>Hasil tersimpan berdasarkan versi soal dan versi quiz saat pengerjaan.</p></div>
<nav class="qq-analytics-page-links qq-analytics-entry-links" aria-label="Navigasi riwayat Quiz Kilat">
    @unless(config('pilot.mode'))
    <x-sg.button variant="secondary" :href="route('member.quick-quizzes.analytics')">Analisis Quiz Kilat →</x-sg.button>
    @endunless
    <x-sg.button variant="secondary" :href="route('member.quick-quizzes.index')">Kembali ke katalog</x-sg.button>
</nav></div>
@include('member.partials.history-filter')
@if($attempts->isEmpty())<section class="workspace-note"><strong>Belum ada hasil Quiz Kilat</strong><p>Mulai quiz yang sudah terbit ketika kuota harian Anda tersedia.</p></section>
@else
<div class="workspace-lines qq-list">@foreach($attempts as $attempt)
<x-member.history-row class="workspace-line" :title="$attempt->version?->title ?? 'Quiz Kilat'"
    :meta="'v'.$attempt->version?->version_number.' · '.(($attempt->finished_at ?? $attempt->started_at)?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '—').' WIB'"
    :status="$attempt->status" :active="$attempt->status === 'active'"
    :score="$attempt->status === 'active' ? null : number_format((float)$attempt->score_percent,2,',','.').'%'"
    :score-detail="$attempt->correct_count.'/'.$attempt->total_questions.' benar'"
    :href="$attempt->status === 'active' ? \App\Support\PublicReference::url('member.quick-quizzes.take',$attempt) : \App\Support\PublicReference::url('member.quick-quizzes.result',$attempt)" />
@endforeach</div>
@endif
@include('member.partials.pagination',['paginator'=>$attempts,'paginationLabel'=>'Halaman riwayat Quiz Kilat'])
@endsection
