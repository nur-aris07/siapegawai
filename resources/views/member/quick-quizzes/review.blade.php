@extends('layouts.workspace')
@section('title', 'Hasil & ulasan Quiz Kilat')
@section('content')
<div class="workspace-heading qq-review-heading">
    <div>
        <a class="task-back" href="{{ route('member.quick-quizzes.history') }}">← Riwayat Quiz Kilat</a>
        <h1>Hasil &amp; ulasan</h1>
        <p>{{ $attempt->version?->title }} · Versi {{ $attempt->version?->version_number }} · {{ $attempt->status === 'completed' ? 'Selesai' : 'Sesi terhenti karena batas pemulihan terlampaui' }}</p>
    </div>
</div>
<div id="qq-review-app">
    @include('member.quick-quizzes.partials.review')
</div>
<p class="member-disclaimer">Ulasan bersifat pribadi, tidak menambah kuota, tidak mengubah penilaian, dan bukan nilai resmi CPNS atau nilai CAT.</p>
@vite('resources/js/member-quick-quizzes.js')
@endsection
