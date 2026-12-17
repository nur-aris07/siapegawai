@extends('layouts.workspace')
@section('title','Riwayat dan progres tryout')
@section('content')
<div class="workspace-heading member-history-heading">
    <div>
        <a class="task-back" href="{{ route('member.analytics.index') }}">Analisis Kemampuan →</a>
        <span class="workspace-label">PERKEMBANGAN BELAJAR</span>
        <h1>Riwayat &amp; progres tryout</h1>
        <p>Hasil latihan anggota yang tersimpan di akunmu. Nilai dihitung dari versi soal yang digunakan pada percobaan tersebut.</p>
    </div>
    <x-sg.button variant="secondary" :href="route('member.tryouts.index')">Lihat tryout tersedia</x-sg.button>
</div>

<section aria-labelledby="member-progress-title">
    <h2 id="member-progress-title" class="member-history-section-heading">Ringkasan hasil</h2>
    <div class="member-progress-metrics">
        <div><strong>{{ (int) ($metrics->sessions_count ?? 0) }}</strong><span>Percobaan selesai</span></div>
        <div><strong>{{ $metrics?->best_score !== null ? number_format((float) $metrics->best_score, 1, ',', '.') . '%' : '—' }}</strong><span>Skor terbaik</span></div>
        <div><strong>{{ $metrics?->average_score !== null ? number_format((float) $metrics->average_score, 1, ',', '.') . '%' : '—' }}</strong><span>Rata-rata skor</span></div>
        <div><strong>{{ (int) ($metrics->correct_total ?? 0) }}</strong><span>Total jawaban benar</span></div>
    </div>
</section>

@if($active->total()>0)
<x-member.active-session-band heading-id="member-active-title">
    @foreach($active as $attempt)
        <x-member.active-session-row :title="$attempt->package?->name ?? 'Tryout'" :meta="'Percobaan '.$attempt->attempt_number.' · Batas waktu '.$attempt->expires_at?->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB · '.$attempt->total_questions.' soal'" :href="\App\Support\PublicReference::url('member.tryouts.take',$attempt)" />
    @endforeach
    @include('member.partials.pagination',['paginator'=>$active,'paginationLabel'=>'Halaman sesi aktif'])
</x-member.active-session-band>
@endif

@include('member.tryouts.partials.subject-analysis', ['subjectAnalysis' => $subjectAnalysis, 'headingId' => 'member-history-subject-title', 'title' => 'Analisis hasil per materi'])

<section aria-labelledby="member-history-title" class="member-history-section">
    <div class="member-history-section-top">
        <h2 id="member-history-title" class="member-history-section-heading">Riwayat percobaan</h2>
        <span class="member-history-meta">{{ $history->total() }} hasil tersimpan</span>
    </div>
    @include('member.partials.history-filter',['historyAnchor'=>'#member-history-title'])
    @if($history->isEmpty())
    <div class="workspace-note">
        <strong>Belum ada hasil tryout</strong>
        <p>Setelah kamu mengumpulkan jawaban atau waktu pengerjaan habis, hasil akan tampil di sini.</p>
        <x-sg.action-link class="text-link" :href="route('member.tryouts.index')">Pilih tryout →</x-sg.action-link>
    </div>
    @else
    <div class="member-history-list">
        @foreach($history as $attempt)
        <x-member.history-row :title="$attempt->package?->name ?? 'Tryout'"
            :meta="($attempt->package?->code ?? 'TRYOUT').' · Percobaan '.$attempt->attempt_number.' · '.$attempt->finished_at?->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB'.($attempt->package?->status === 'archived' ? ' · Template diarsipkan' : '')"
            :status="$attempt->status" :score="number_format((float) $attempt->score_percent, 1, ',', '.').'%'"
            :score-detail="$attempt->correct_count.' benar · '.$attempt->answered_count.'/'.$attempt->total_questions.' dijawab'"
            :href="\App\Support\PublicReference::url('member.tryouts.result',$attempt)" />
        @endforeach
    </div>
    @endif
    @include('member.partials.pagination',['paginator'=>$history,'paginationAnchor'=>'#member-history-title','paginationLabel'=>'Halaman riwayat tryout'])
</section>

@if($hasMoreExpired)
<p class="member-disclaimer">Sebagian sesi lama masih diproses sebagai waktu habis. Buka kembali halaman ini untuk memperbarui ringkasan.</p>
@endif
<p class="member-disclaimer">Skor latihan menggunakan 1 poin per jawaban benar; bukan bobot SKD/TKP resmi. Data riwayat demo Guest tidak digabungkan dengan riwayat akun.</p>
@endsection
