@extends('layouts.workspace')
@section('title',$practice->title)
@section('content')
<div class="workspace-heading"><div><span class="workspace-label">LATIHAN KELAS</span><h1>{{ $practice->title }}</h1><p>{{ $practice->description }}</p></div><a class="text-link" href="{{ \App\Support\PublicReference::url('member.class-practices.index',$class) }}">← Daftar latihan</a></div>
@include('components.form-errors')
<section class="class-practice-intro" aria-labelledby="class-practice-instructions-title">
    <dl class="class-practice-metrics" aria-label="Ketentuan latihan">
        <div><dt>Jumlah soal</dt><dd>{{ $practice->items_count }} soal</dd></div>
        <div><dt>Durasi</dt><dd>{{ $practice->duration_minutes }} menit</dd></div>
        <div><dt>Batas percobaan</dt><dd>Maks. {{ $practice->max_attempts }} percobaan</dd></div>
    </dl>
    <section class="workspace-note class-practice-instructions">
        <h3 id="class-practice-instructions-title">Petunjuk pengerjaan</h3>
        <p>Jawaban disimpan otomatis. Kunci dan pembahasan hanya tersedia setelah sesi selesai. Waktu berlaku untuk seluruh sesi dan tetap berjalan meskipun browser ditutup.</p>
    </section>
    <div class="class-practice-start">
        @if($attemptCount >= $practice->max_attempts && !$hasActiveAttempt)
            <p>Batas percobaan tercapai. Lihat hasil &amp; ulasan pada riwayat latihan.</p>
        @else
            <form method="POST" action="{{ \App\Support\PublicReference::url('member.class-practices.start',[$class,$practice]) }}">@csrf
                <button class="button button-primary" type="submit">{{ $hasActiveAttempt ? 'Lanjutkan sesi' : 'Mulai latihan' }}</button>
            </form>
        @endif
    </div>
</section>
<section class="class-practice-history" aria-labelledby="class-practice-history-title">
    <h2 id="class-practice-history-title">Riwayat percobaan</h2>
    <div class="workspace-lines">
        @forelse($attempts as $attempt)
            @include('member.class-practices.attempt-row',['showPracticeName'=>false])
        @empty
            <p>Belum ada percobaan untuk latihan ini.</p>
        @endforelse
    </div>
    @if($attemptCount>0)<p class="participant-history-more"><a class="text-link" href="{{ \App\Support\PublicReference::url('member.class-practices.index',['class'=>$class,'practice'=>$practice->id]) }}#class-practice-history-title">Lihat riwayat lengkap ({{ $attemptCount }}) →</a></p>@endif
</section>
@endsection
