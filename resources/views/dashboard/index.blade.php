@extends('layouts.workspace')
@section('title','Dashboard Peserta')
@section('content')
<div class="workspace-heading">
    <div>
        <span class="workspace-label">RINGKASAN PESERTA</span>
        <h1>Selamat datang, {{ $user->name }}</h1>
        <p>Akunmu aktif. Pilih kegiatan belajar yang saat ini tersedia.</p>
    </div>
    <span class="state-tag state-active">Akun aktif</span>
</div>
<section class="participant-home-account" aria-label="Akses dan pengajuan paket">
  <div class="participant-home-membership">
    <span class="workspace-label">PAKET AKTIF</span>
    @if($membership)
    <h2>{{ ($membership['version'] ?? $membership['plan']->publishedVersion)?->title ?? $membership['plan']->name }}</h2>
    <p>Konten umum tersedia · {{ count($entitlementScope['qq_ids'] ?? []) }} QQ, {{ count($entitlementScope['cat_ids'] ?? []) }} CAT, {{ count($entitlementScope['class_ids'] ?? []) }} Kelas dalam hak khusus.</p>
    @if($membership['active_membership']?->ends_at)<p>Berlaku hingga <strong>{{ $membership['active_membership']->ends_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</strong></p>@else<p>Akses dasar tanpa batas waktu.</p>@endif
    @else<h2>Keanggotaan</h2><p>Lihat informasi paket dan manfaat yang tersedia.</p>@endif
    <a class="text-link" href="{{ route('page.paket') }}">Lihat rincian paket →</a>
  </div>
  <div class="participant-home-request">
    <span class="workspace-label">PENGAJUAN PAKET</span>
    @if($latestRequest)
    <h2>{{ $latestRequest->targetVersion->title }}</h2>
    <p><strong class="participant-request-status participant-request-status--{{ $latestRequest->status }}">{{ match($latestRequest->status){'pending'=>'Menunggu verifikasi','completed'=>'Selesai','rejected'=>'Ditolak',default=>'Status tidak dikenal'} }}</strong> · {{ $latestRequest->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</p>
    <p>{{ $pendingCount }} pengajuan menunggu keputusan.</p>
    <a class="text-link" href="{{ route('member.packages.request',$latestRequest) }}">Rincian pengajuan →</a>
    @else<h2>Belum ada pengajuan</h2><p>Pantau pengajuan dan keputusan admin dari sini.</p>@endif
    <a class="text-link" href="{{ route('member.packages.requests.index') }}">Riwayat pengajuan →</a>
  </div>
</section>
<section class="participant-home-section" aria-labelledby="participant-learning-title">
    <span class="workspace-label">LANGKAH BERIKUTNYA</span>
    <h2 id="participant-learning-title">Lanjut belajar</h2>
    <p class="participant-home-lead">Pilih aktivitas yang tersedia. Riwayat dan analisis dapat dibuka melalui domain masing-masing.</p>
    <div class="participant-home-tasks">
        <article class="participant-home-task">
            <span class="workspace-label">01 · UJIAN LATIHAN</span>
            <h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-clipboard"/></svg>Tryout saya</h3>
            <p>{{ $availableTryouts }} template diterbitkan · {{ $memberAttempts }} percobaan tersimpan. Mulai, lanjutkan, atau periksa hasil.</p>
            <a class="text-link" href="{{ route('member.tryouts.index') }}">Buka Tryout →</a>
        </article>
        <article class="participant-home-task">
            <span class="workspace-label">02 · PEMBELAJARAN</span>
            <h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-book"/></svg>Kelas saya</h3>
            <p>Buka materi dan latihan kelas yang aksesnya sudah diberikan. Lanjutkan progres tersimpan.</p>
            <a class="text-link" href="{{ route('member.classes.index') }}">Buka Kelas →</a>
        </article>
        <article class="participant-home-task">
            <span class="workspace-label">03 · LATIHAN CEPAT</span>
            <h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-clock"/></svg>Quiz Kilat</h3>
            <p>Kerjakan soal singkat dengan waktu per soal dan tinjau hasil sesi yang sudah selesai.</p>
            <a class="text-link" href="{{ route('member.quick-quizzes.index') }}">Buka Quiz Kilat →</a>
        </article>
    </div>
</section>
<section class="participant-home-section participant-home-analysis" aria-labelledby="participant-analysis-title">
    <div>
        <span class="workspace-label">REFLEKSI BELAJAR</span>
        <h2 id="participant-analysis-title"><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-chart-bar"/></svg>Analisis Kemampuan</h2>
        <p>Periksa tren Tryout, progres materi Kelas, dan ketepatan Quiz Kilat secara terpisah. Hasilnya bukan satu skor gabungan atau nilai CAT resmi.</p>
        <a class="text-link" href="{{ route('member.analytics.index') }}">Buka Analisis Kemampuan →</a>
    </div>
    <div class="participant-home-analysis-info" aria-label="Tiga jenis analisis">
        <p><strong>CAT / Tryout</strong> <span>Tren hasil sesi final</span></p>
        <p><strong>Latihan Kelas</strong> <span>Progres materi dan hasil latihan</span></p>
        <p><strong>Quiz Kilat</strong> <span>Ketepatan dan waktu respons</span></p>
    </div>
</section>
<section class="participant-home-public" aria-labelledby="participant-public-title">
    <h2 id="participant-public-title">Jelajahi konten publik</h2>
    <p>Contoh latihan dan informasi kelas tetap dapat dibaca tanpa memenuhi navigasi utama peserta.</p>
    <nav class="participant-home-public-links" aria-label="Konten publik">
        <a href="{{ route('practice.intro') }}">Demo SKD →</a>
        <a href="{{ route('questions.index') }}">Bank soal contoh →</a>
        <a href="{{ route('page.kelas') }}">Katalog kelas →</a>
    </nav>
</section>
@endsection
