@extends('layouts.workspace')
@section('title','Dashboard Peserta')
@section('content')
<div class="participant-dashboard" data-learning-dashboard>
    <div class="workspace-heading">
        <div>
            <span class="workspace-label">RINGKASAN PESERTA</span>
            <h1>Selamat datang, {{ $user->name }}</h1>
            <p>{{ count($learning['actions']) ? 'Lanjutkan persiapan Anda dari aktivitas yang tersedia.' : 'Pilih langkah belajar sesuai kebutuhan Anda.' }}</p>
        </div>
        <span class="state-tag state-active">Akun aktif</span>
    </div>
    @if($latestRequest && $latestRequest->status === 'pending')
        <section class="dashboard-notice" data-dashboard-pending aria-label="Pengajuan paket tertunda">
            <div><strong>Menunggu verifikasi · {{ $latestRequest->targetVersion->title }}</strong><p>Paket aktif Anda belum berubah. Referensi {{ $latestRequest->reference }}.</p></div>
            <a class="text-link" href="{{ \App\Support\PublicReference::url('member.packages.request',$latestRequest) }}">Rincian pengajuan →</a>
        </section>
    @endif
    <div class="dashboard-columns">
        <div class="dashboard-main">
            <section class="participant-home-section dashboard-learning" aria-labelledby="participant-learning-title">
                <span class="workspace-label">LANGKAH BERIKUTNYA</span>
                <h2 id="participant-learning-title">Lanjut belajar</h2>
                @php($activeActions = collect($learning['actions'])->filter(fn($action) => in_array($action['kind'], ['cat', 'qq'], true)))
                @php($followActions = collect($learning['actions'])->reject(fn($action) => in_array($action['kind'], ['cat', 'qq'], true)))
                @if($activeActions->isNotEmpty())
                    <div class="f5-active-band" aria-label="Sesi aktif">
                    @foreach($activeActions as $action)
                    <article class="dashboard-action f5-active-action" data-dashboard-action="{{ $action['kind'] }}">
                        <div><span class="dashboard-action-label">{{ $action['kind'] === 'cat' ? 'SESI TRYOUT AKTIF' : 'SESI QUIZ KILAT AKTIF' }}</span><h3>{{ $action['title'] }}</h3><p>{{ $action['detail'] }}</p></div>
                        <a class="dashboard-action-link" href="{{ $action['url'] }}">{{ $action['label'] }} →</a>
                    </article>
                    @endforeach
                    </div>
                @elseif($followActions->isEmpty())
                    <article class="dashboard-action" data-dashboard-empty>
                        <div><span class="dashboard-action-label">PILIH LANGKAH BELAJAR</span>
                            @if($learning['review'] && $learning['review']['counts']['tersisa'] > 0)
                                <h3>Tinjau kembali latihan terakhir</h3><p>{{ $learning['review']['counts']['tersisa'] }} soal masih perlu dibaca.</p>
                            @elseif($learning['canStartQq'])
                                <h3>Mulai latihan singkat</h3><p>Pilih Quiz Kilat dan kerjakan sesuai kuota Anda.</p>
                            @else
                                <h3>Temukan kegiatan belajar yang tersedia</h3><p>Jelajahi tryout, kelas, atau latihan contoh. Akses mengikuti ketentuan masing-masing.</p>
                            @endif
                        </div>
                        @if($learning['review'] && $learning['review']['counts']['tersisa'] > 0)
                            <a class="dashboard-action-link" href="{{ $learning['review']['url'] }}">Lanjutkan ulasan →</a>
                        @elseif($learning['canStartQq'])
                            <a class="dashboard-action-link" href="{{ route('member.quick-quizzes.index') }}">Pilih Quiz Kilat →</a>
                        @else
                            <a class="dashboard-action-link" href="{{ $availableTryouts > 0 ? route('member.tryouts.index') : ($learning['hasClass'] ? route('member.classes.index') : route('practice.intro')) }}">{{ $availableTryouts > 0 ? 'Buka Tryout' : ($learning['hasClass'] ? 'Buka Kelas' : 'Buka Demo SKD') }} →</a>
                        @endif
                    </article>
                @endif
                @foreach($followActions as $action)
                    <article class="dashboard-action f5-follow-action" data-dashboard-action="{{ $action['kind'] }}"><div><span class="dashboard-action-label">PEMBELAJARAN KELAS</span><h3>{{ $action['title'] }}</h3><p>{{ $action['detail'] }}</p></div><a class="dashboard-action-link" href="{{ $action['url'] }}">{{ $action['label'] }} →</a></article>
                @endforeach
                @if($learning['staleQq'] || $learning['expiredCat'])
                    <div class="dashboard-notice dashboard-notice-compact" data-dashboard-expired>
                        <div><strong>Sesi melewati batas waktu</strong><p>Periksa sesi untuk menyelesaikan statusnya. Tidak ada waktu tambahan.</p></div>
                        <div class="dashboard-links">
                            @if($learning['staleQq'])<a class="text-link" href="{{ \App\Support\PublicReference::url('member.quick-quizzes.take',$learning['staleQq']) }}">Periksa sesi QQ →</a>@endif
                            @if($learning['expiredCat'])<a class="text-link" href="{{ \App\Support\PublicReference::url('member.tryouts.result',$learning['expiredCat']) }}">Periksa hasil CAT →</a>@endif
                        </div>
                    </div>
                @endif
            </section>
        <section class="participant-home-section f5-dashboard-choices" aria-label="Pilihan pembelajaran"><h2>Jelajahi pembelajaran</h2>
                <div class="participant-home-tasks dashboard-domains">
                    <article class="participant-home-task"><h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-clipboard"/></svg>Tryout saya</h3><p>{{ $availableTryouts }} template diterbitkan dalam akses Anda.</p><a class="text-link" href="{{ route('member.tryouts.index') }}">Buka Tryout →</a></article>
                    <article class="participant-home-task"><h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-book"/></svg>Kelas saya</h3><p>Materi dan latihan kelas sesuai akses Anda.</p><a class="text-link" href="{{ route('member.classes.index') }}">Buka Kelas →</a></article>
                    <article class="participant-home-task"><h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-clock"/></svg>Quiz Kilat</h3><p>Latihan singkat dan pembahasan jawaban.</p><a class="text-link" href="{{ route('member.quick-quizzes.index') }}">Buka Quiz Kilat →</a></article>
                </div>
        </section>
        </div>
        <aside class="dashboard-aside" aria-label="Fokus ulasan dan akses belajar">
            <section class="dashboard-side-section" aria-labelledby="dashboard-review-title" data-dashboard-review>
                <span class="workspace-label">FOKUS ULASAN</span><h2 id="dashboard-review-title">Baca kembali</h2>
                @if($learning['review'])
                    @php($review = $learning['review'])
                    <p class="dashboard-review-name">{{ $review['title'] }}</p>
                    @if($review['counts']['perlu'] > 0)
                        <div class="dashboard-review-count"><strong>{{ $review['counts']['ditinjau'] }} / {{ $review['counts']['perlu'] }}</strong><span>{{ $review['counts']['tersisa'] }} tersisa</span></div>
                        <progress class="dashboard-progress" max="{{ $review['counts']['perlu'] }}" value="{{ $review['counts']['ditinjau'] }}" aria-label="Pembahasan sudah dibaca"></progress>
                        <p class="dashboard-muted">{{ $review['counts']['tersisa'] ? 'Pembahasan yang belum dibaca dari sesi terakhir.' : 'Seluruh pembahasan prioritas sesi terakhir telah ditandai dibaca.' }} Bukan ukuran penguasaan materi.</p>
                        @if(count($review['topics']))<ul class="dashboard-topics">@foreach($review['topics'] as $topic)<li><span>{{ $topic['topic'] }}</span><strong>{{ $topic['total'] - $topic['reviewed'] }} soal</strong></li>@endforeach</ul>@endif
                    @else<p class="dashboard-muted">Tidak ada jawaban salah atau waktu habis yang terkunci pada sesi terakhir.</p>@endif
                    <a class="text-link" href="{{ $review['url'] }}">{{ $review['counts']['tersisa'] > 0 ? 'Lanjutkan ulasan' : 'Lihat hasil & ulasan' }} →</a>
                @elseif(empty($learning['additionalReviews']))<p class="dashboard-muted">Belum ada sesi Quiz Kilat final untuk diulas.</p><a class="text-link" href="{{ route('member.quick-quizzes.index') }}">Buka Quiz Kilat →</a>@endif
                @foreach(($learning['additionalReviews'] ?? []) as $extra)
                    <div class="f6-dashboard-review" data-f6-dashboard-review="{{ $extra['domain'] }}">
                        <span class="workspace-label">{{ $extra['domain'] === 'cat' ? 'TRYOUT CAT' : 'LATIHAN KELAS' }}</span><p class="dashboard-review-name">{{ $extra['title'] }}</p>
                        <div class="dashboard-review-count"><strong>{{ $extra['counts']['ditinjau'] }} / {{ $extra['counts']['perlu'] }}</strong><span>{{ $extra['counts']['tersisa'] }} tersisa</span></div>
                        <progress class="dashboard-progress" max="{{ $extra['counts']['perlu'] }}" value="{{ $extra['counts']['ditinjau'] }}" aria-label="Soal sudah ditinjau"></progress>
                        <a class="text-link" href="{{ $extra['url'] }}">Lanjutkan ulasan →</a>
                    </div>
                @endforeach
            </section>
            <section class="dashboard-side-section dashboard-access" aria-labelledby="dashboard-access-title">
                <span class="workspace-label">AKSES PEMBELAJARAN</span><h2 id="dashboard-access-title">{{ $learning['quota']['plan_name'] ?? $membership['plan']->name }}</h2>
                @if($membership['active_membership']?->ends_at)<p>Berlaku hingga <strong>{{ $membership['active_membership']->ends_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong></p>
                @else<p>{{ $membership['active_membership'] ? 'Akses tanpa tanggal berakhir.' : 'Akses dasar tanpa batas waktu.' }}</p>@endif
                @if($entitlementScope !== null)<p class="dashboard-muted">Konten umum tersedia sesuai aturan. Hak khusus: {{ count($entitlementScope['qq_ids'] ?? []) }} QQ, {{ count($entitlementScope['cat_ids'] ?? []) }} CAT, {{ count($entitlementScope['class_ids'] ?? []) }} Kelas.</p>@endif
                <div class="dashboard-quota" data-dashboard-quota>
                    <h3>Kuota Quiz Kilat hari ini</h3>
                    @if(!$learning['quota']['allowed'])<p>Kuota belum tersedia.</p>
                    @elseif($learning['quota']['unlimited'])<strong>Tanpa batas</strong><p>{{ $learning['quota']['consumed'] }} percobaan digunakan.</p>
                    @else
                        <strong>{{ $learning['quota']['remaining'] }} tersisa</strong><p>{{ $learning['quota']['consumed'] }} dari {{ $learning['quota']['daily_limit'] }} percobaan digunakan.</p>
                        <progress class="dashboard-progress" max="{{ max(1,$learning['quota']['daily_limit']) }}" value="{{ min($learning['quota']['daily_limit'],$learning['quota']['consumed']) }}" aria-label="Kuota harian digunakan"></progress>
                        @if($learning['quota']['remaining'] === 0)<p class="dashboard-muted">Kuota habis. Coba kegiatan lain atau kembali setelah pergantian hari WIB.</p>@endif
                    @endif
                </div>
                <div class="dashboard-links"><a class="text-link" href="{{ route('page.paket') }}">Rincian paket →</a><a class="text-link" href="{{ route('member.packages.requests.index') }}">Riwayat pengajuan →</a></div>
            </section>
        </aside>
        <div class="f5-dashboard-reflection">
            <section class="participant-home-section" aria-labelledby="dashboard-activity-title">
                <div class="dashboard-section-heading"><div><span class="workspace-label">REFLEKSI BELAJAR</span><h2 id="dashboard-activity-title">Aktivitas belajar</h2></div><span class="dashboard-muted">{{ $learning['period'] }}</span></div>
                <dl class="dashboard-metrics" data-dashboard-metrics>
                    <div><dt>Quiz selesai</dt><dd data-stat="qq">{{ $learning['stats']['qq'] }}</dd></div>
                    <div><dt>Tryout final</dt><dd data-stat="cat">{{ $learning['stats']['cat'] }}</dd></div>
                    <div><dt>Materi selesai</dt><dd data-stat="class">{{ $learning['stats']['class'] }}</dd></div>
                </dl>
                <p class="dashboard-muted">7 hari kalender (WIB) · Materi dari kelas yang masih dapat diakses.</p>
                <h3 class="dashboard-recent-title">Aktivitas terakhir</h3>
                @forelse($learning['recent'] as $activity)
                    <article class="dashboard-recent" data-dashboard-recent>
                        <div class="dashboard-recent-type">{{ $activity['kind'] }}</div>
                        <div><h4>{{ $activity['title'] }}</h4><p>{{ $activity['at']->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB · {{ $activity['detail'] }}</p></div>
                        <a class="text-link" href="{{ $activity['url'] }}">{{ $activity['label'] }} →</a>
                    </article>
                @empty
                    <p class="dashboard-empty" data-dashboard-no-history>Belum ada aktivitas selesai. Hasil belajar akan muncul setelah Anda menyelesaikan latihan atau materi.</p>
                @endforelse
                <div class="dashboard-analysis"><h3><svg class="participant-task-icon" aria-hidden="true"><use href="#ic-chart-bar"/></svg>Analisis Kemampuan</h3><p>Pelajari hasil QQ, CAT dan Kelas secara terpisah.</p><a class="text-link" href="{{ route('member.analytics.index') }}">Buka Analisis Kemampuan →</a></div>
            </section>
        </div>
    </div>
    <section class="participant-home-public" aria-labelledby="participant-public-title">
        <h2 id="participant-public-title">Jelajahi konten publik</h2>
        <nav class="participant-home-public-links" aria-label="Konten publik"><a href="{{ route('practice.intro') }}">Demo SKD →</a><a href="{{ route('questions.index') }}">Bank soal contoh →</a><a href="{{ route('page.kelas') }}">Katalog kelas →</a></nav>
    </section>
</div>
@endsection
