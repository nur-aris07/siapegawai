<div class="f6-review" data-f6-review>
    <div class="workspace-heading"><div><span class="workspace-label">{{ $domain === 'cat' ? 'TRYOUT CAT' : 'LATIHAN KELAS' }} · HASIL &amp; ULASAN</span><h1>{{ $title }}</h1><p>Percobaan {{ $attempt->attempt_number }} · {{ $attempt->status === 'timed_out' ? 'Waktu habis' : 'Dikumpulkan' }} · {{ $attempt->finished_at?->format('d M Y H:i') }}</p></div><a class="button button-outline" href="{{ $domain === 'cat' ? route('member.tryouts.index') : \App\Support\PublicReference::url('member.class-practices.index',$classId) }}">Kembali ke daftar</a></div>
    <div class="member-result-summary"><div><strong>{{ $attempt->correct_count }} / {{ $attempt->total_questions }}</strong><span>Jawaban benar</span></div><div><strong>{{ $attempt->answered_count }} / {{ $attempt->total_questions }}</strong><span>Soal dijawab</span></div><div><strong>{{ $attempt->score_percent }}%</strong><span>{{ $domain === 'cat' ? 'Skor latihan' : 'Skor latihan internal' }}</span></div></div>
    @if($domain === 'cat')
        @include('member.tryouts.partials.subject-analysis', ['subjectAnalysis' => $subjectAnalysis, 'headingId' => 'member-result-subject-title', 'title' => 'Hasil per materi pada percobaan ini'])
    @else
        <section class="member-history-section" aria-labelledby="member-result-subject-title"><h2 id="member-result-subject-title" class="member-history-section-heading">Hasil per materi pada percobaan ini</h2>
            <div class="member-history-list">@forelse($subjectRows as $row)<article class="member-history-record"><div class="member-history-record-main"><h3>{{ $row['code'] }} · {{ $row['name'] }}</h3><p>{{ $row['total'] }} soal · {{ $row['correct'] }} benar · {{ $row['wrong'] }} salah · {{ $row['empty'] }} tidak dijawab @if($row['unavailable']) · {{ $row['unavailable'] }} kunci tidak tersedia @endif</p></div></article>@empty<p>Belum ada data materi.</p>@endforelse</div>
        </section>
    @endif
    <section class="f6-review-progress" aria-labelledby="f6-progress-title"><h2 id="f6-progress-title">Progres ulasan</h2><p><strong data-f6-progress>{{ $counts['ditinjau'] }} / {{ $counts['perlu'] }}</strong> soal telah ditinjau · {{ $counts['tersisa'] }} tersisa</p><progress aria-label="Soal sudah ditinjau" max="{{ max(1,$counts['perlu']) }}" value="{{ $counts['ditinjau'] }}"></progress><p class="dashboard-muted">Penanda ini membantu mengatur ulasan pribadi, bukan ukuran penguasaan materi. Skor latihan tidak berubah.</p></section>
    @if(session('status'))<p class="workspace-note" role="status">{{ session('status') }}</p>@endif
    @if($counts['unavailable'] > 0)<p class="workspace-note">{{ $counts['unavailable'] }} soal tidak memiliki kunci yang tersedia. Soal tersebut tidak dihitung sebagai kebutuhan ulasan.</p>@endif
    <div class="f6-review-grid" id="pembahasan">
        <section aria-labelledby="f6-review-list" class="f6-review-main">
            <h2 id="f6-review-list" tabindex="-1">Pembahasan jawaban</h2>
            <p>Pembahasan tiap soal · {{ $cards->count() }} soal pada pilihan ini. Jumlah pada filter berlaku untuk seluruh percobaan.</p>
            <nav class="f6-review-filters" aria-label="Filter jawaban">
                @foreach(['tersisa'=>'Belum ditinjau','salah'=>'Salah','kosong'=>'Kosong','ditinjau'=>'Ditinjau','semua'=>'Semua'] as $key=>$label)
                    <a data-f6-filter="{{ $key }}" class="qq-review-filter {{ $filter === $key ? 'is-active' : '' }}" href="{{ \App\Support\PublicReference::url($routePrefix.'.result', $routeParams + ['filter'=>$key,'topic'=>$topic]) }}#pembahasan" @if($filter === $key) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] }}</span></a>
                @endforeach
            </nav>
            @if($topics->isNotEmpty())<p class="f6-mobile-jump"><a class="text-link" href="#f6-topic-title">Fokus per topik ↓</a></p>@endif
            @if($topic)<p>Fokus topik aktif · <a class="text-link" href="{{ \App\Support\PublicReference::url($routePrefix.'.result',$routeParams+['filter'=>$filter]) }}#pembahasan">Hapus filter topik</a></p>@endif
            @forelse($cards as $card)
                @php
                    $item = $card['item'];
                    $answer = $card['answer'];
                    $key = $item->version?->options?->firstWhere('is_correct', true);
                @endphp
                <article id="f6-item-{{ \App\Support\PublicReference::value($item) }}" class="member-review-item" data-f6-item="{{ \App\Support\PublicReference::value($item) }}" data-f6-kind="{{ $card['kind'] }}">
                    <div class="f6-review-card-heading"><span class="workspace-label">SOAL {{ $item->sort_order }} · {{ $item->subject_code_snapshot ?: 'MATERI' }} · {{ $item->version?->question?->code }} · v{{ $item->version?->version_number }}</span><span class="qq-review-state {{ $card['kind'] === 'benar' ? 'qq-review-state--benar' : ($card['kind'] === 'salah' ? 'qq-review-state--salah' : 'qq-review-state--waktu_habis') }}">{{ ['benar'=>'Benar','salah'=>'Belum tepat','kosong'=>'Tidak dijawab','unavailable'=>'Kunci tidak tersedia'][$card['kind']] }}</span></div>
                    <h3>{{ $item->version?->body }}</h3>
                    <x-question-version-media :version="$item->version" media-slot="stem" :domain="$domain" :attempt="$attempt" :item="$item" :class-id="$classId" />
                    <p>Jawaban Anda: <strong>{{ $answer?->answer_label ?: 'Tidak dijawab' }}</strong> · Kunci: <strong>{{ $key?->label ?: '—' }}</strong></p>
                    <ul class="fig-participant-result-options" aria-label="Seluruh pilihan jawaban">
                        @foreach($item->version?->options ?? [] as $choice)
                            <li><strong>{{ $choice->label }}.</strong> <span>{{ $choice->body }}<x-question-version-media :version="$item->version" :media-slot="'option_'.$choice->label" :domain="$domain" :attempt="$attempt" :item="$item" :class-id="$classId" /></span>@if($key?->label === $choice->label)<em>Kunci benar</em>@endif @if($answer?->answer_label === $choice->label)<em>Pilihan Anda</em>@endif</li>
                        @endforeach
                    </ul>
                    <div class="member-explanation"><strong>Pembahasan</strong><p>{{ $item->version?->explanation ?: 'Pembahasan teks belum tersedia.' }}</p><x-question-version-media :version="$item->version" media-slot="explanation" :domain="$domain" :attempt="$attempt" :item="$item" :class-id="$classId" /></div>
                    @if($card['eligible'])
                        <form class="f6-review-state" method="post" action="{{ \App\Support\PublicReference::url($routePrefix.'.review.state', $routeParams+['item'=>$item->id]) }}">@csrf<input type="hidden" name="reviewed" value="{{ $card['reviewed'] ? '0' : '1' }}"><input type="hidden" name="filter" value="{{ $filter }}">@if($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
                            <button class="button button-outline" type="submit" data-f6-mark>{{ $card['reviewed'] ? 'Batalkan tanda ditinjau' : 'Tandai sudah ditinjau' }}</button>
                            @if($card['reviewed'])<span>Sudah ditinjau</span>@endif
                        </form>
                    @endif
                </article>
            @empty
                <div class="workspace-note" role="status"><strong>{{ $counts['perlu'] === 0 ? 'Tidak ada soal yang perlu ditinjau' : 'Tidak ada soal pada filter ini' }}</strong><p>Gunakan filter Semua untuk membaca pembahasan lainnya.</p></div>
            @endforelse
        </section>
        <aside class="f6-review-topics" aria-labelledby="f6-topic-title"><h2 id="f6-topic-title">Fokus per topik</h2><p>Topik berdasarkan versi soal yang digunakan pada percobaan ini.</p>
            @forelse($topics as $row)
                <a class="f6-topic-link" href="{{ \App\Support\PublicReference::url($routePrefix.'.result',$routeParams+['filter'=>$filter,'topic'=>$row['key']]) }}#pembahasan" @if($topic === $row['key']) aria-current="page" @endif><span><strong>{{ $row['topic'] }}</strong><small>{{ $row['subject'] }}</small></span><span>{{ $row['total']-$row['reviewed'] }} tersisa</span></a>
            @empty<p>Belum ada kebutuhan ulasan per topik.</p>@endforelse
            <p class="f6-mobile-jump"><a class="text-link" href="#pembahasan">Kembali ke pembahasan ↑</a></p>
        </aside>
    </div>
    <p class="member-disclaimer">Ulasan menggunakan versi soal yang dikunci pada template. {{ $domain === 'cat' ? 'Penilaian ini bukan simulasi resmi BKN.' : 'Skor latihan kelas ini bukan skor resmi CPNS. Hasil latihan tidak masuk riwayat Tryout CAT atau progres materi selesai.' }}</p>
</div>
