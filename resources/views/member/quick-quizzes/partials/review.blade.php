<div id="qq-review-content" data-attempt="{{ \App\Support\PublicReference::value($attempt) }}" data-filter="{{ $filter }}" data-result-url="{{ \App\Support\PublicReference::url('member.quick-quizzes.result', $attempt) }}" data-review-url="{{ \App\Support\PublicReference::url('member.quick-quizzes.review', $attempt) }}" data-message="{{ session('status', '') }}">
<section class="qq-result-summary qq-unified-summary" aria-label="Statistik hasil Quiz Kilat">
    <div><span class="workspace-label">NILAI</span><strong>{{ number_format($attempt->score_percent, 2, ',', '.') }}%</strong></div>
    <div><span class="workspace-label">BENAR</span><strong class="qq-stat-correct">{{ $attempt->correct_count }} / {{ $attempt->total_questions }}</strong></div>
    <div><span class="workspace-label">SALAH</span><strong class="qq-stat-wrong">{{ $counts['salah'] }}</strong></div>
    <div><span class="workspace-label">WAKTU HABIS</span><strong class="qq-stat-timeout">{{ $counts['waktu_habis'] }}</strong></div>
    @php
        $total = max(1, (int) $attempt->total_questions);
        $correctWidth = min(1000, (int) round(max(0, $counts['semua'] - $counts['salah'] - $counts['waktu_habis']) * 1000 / $total));
        $wrongWidth = min(1000 - $correctWidth, (int) round($counts['salah'] * 1000 / $total));
        $timeoutWidth = min(1000 - $correctWidth - $wrongWidth, (int) round($counts['waktu_habis'] * 1000 / $total));
    @endphp
    <div class="qq-result-distribution"><svg viewBox="0 0 1000 8" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="qq-bar-base" width="1000" height="8"/><rect class="qq-bar-correct" width="{{ $correctWidth }}" height="8"/><rect class="qq-bar-wrong" x="{{ $correctWidth }}" width="{{ $wrongWidth }}" height="8"/><rect class="qq-bar-timeout" x="{{ $correctWidth + $wrongWidth }}" width="{{ $timeoutWidth }}" height="8"/></svg></div>
</section>
<p class="qq-help">{{ $counts['semua'] }} dari {{ $attempt->total_questions }} soal terkunci dapat dibahas. @if($attempt->status === 'abandoned') Hanya soal yang sudah disajikan dan dikunci yang dibuka pada ulasan ini. @endif</p>
<h2 class="qq-section-heading qq-review-progress-heading">Fokus ulasan</h2>
<p class="qq-help">Ulasan ini membantu Anda mengingat bagian yang perlu dibaca lagi. Menandai sudah dibaca tidak mengubah nilai ataupun berarti sudah menguasai materi.</p>
@if(session('status') && request()->header('X-QQ-Review') !== 'fragment')
    <div class="workspace-note qq-review-flash" role="status">{{ session('status') }}</div>
@endif
<section class="qq-review-metrics" aria-label="Progres membaca pembahasan">
    <div><span class="workspace-label">PERLU DITINJAU</span><strong>{{ $counts['perlu'] }}</strong></div>
    <div><span class="workspace-label">SUDAH DIBACA</span><strong>{{ $counts['ditinjau'] }} / {{ $counts['perlu'] }}</strong></div>
    <div><span class="workspace-label">TERSISA</span><strong>{{ $counts['tersisa'] }}</strong></div>
    <div class="qq-review-progress-track"><progress aria-label="Progres membaca" value="{{ $counts['ditinjau'] }}" max="{{ max(1, $counts['perlu']) }}"></progress></div>
</section>

@if($topics->isNotEmpty())
    <section class="qq-review-topics" aria-labelledby="qq-review-topics-heading">
        <h2 id="qq-review-topics-heading">Topik yang perlu saya lihat lagi</h2>
        <p class="qq-help">Urutan berdasarkan banyaknya jawaban salah dan waktu habis pada sesi ini, bukan penilaian kemampuan.</p>
        <ol>
            @foreach($topics->take(3) as $topic)
                <li><span><strong>{{ $topic['topic'] }}</strong><small>{{ $topic['subject'] }}</small></span><span>{{ $topic['total'] }} soal · {{ $topic['reviewed'] }} dibaca</span></li>
            @endforeach
        </ol>
        @if($topics->count() > 3)
            <details class="qq-review-more-topics"><summary>Lihat {{ $topics->count() - 3 }} topik lainnya</summary>
                <ol>
                @foreach($topics->slice(3) as $topic)
                <li><span><strong>{{ $topic['topic'] }}</strong><small>{{ $topic['subject'] }}</small></span><span>{{ $topic['total'] }} soal · {{ $topic['reviewed'] }} dibaca</span></li>
                @endforeach
                </ol>
            </details>
        @endif
    </section>
@endif
<section aria-label="Pembahasan jawaban terkunci">
    <div class="qq-review-list-heading"><h2 class="qq-section-heading" id="qq-review-list-heading" tabindex="-1">Pembahasan jawaban</h2><span>{{ $cards->count() }} soal</span></div>
    <nav class="qq-review-filters" aria-label="Filter jawaban Quiz Kilat">
    @foreach([
        'perlu' => 'Perlu ditinjau',
        'salah' => 'Salah',
        'waktu_habis' => 'Waktu habis',
        'ditinjau' => 'Sudah dibaca',
        'semua' => 'Semua jawaban',
    ] as $key => $name)
        <a data-review-filter="{{ $key }}" class="qq-review-filter {{ $filter === $key ? 'is-active' : '' }}"
           href="{{ \App\Support\PublicReference::url('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => $key]) }}"
           @if($filter === $key) aria-current="page" @endif>
            {{ $name }} <span class="qq-review-filter-count">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</nav>
    <div class="qq-review-request" role="status" aria-live="polite" aria-atomic="true"><span class="qq-review-spinner" hidden aria-hidden="true"></span><span data-review-message></span></div>
    <button class="button button-outline qq-review-retry" type="button" data-review-retry hidden>Coba lagi / sinkronkan</button>

    @if($cards->isEmpty())
        <div class="workspace-note qq-review-empty" role="status">
            <strong>{{ $counts['perlu'] === 0 ? 'Tidak ada soal yang perlu ditinjau' : 'Tidak ada jawaban dalam filter ini' }}</strong>
            <p>{{ $counts['perlu'] === 0 ? 'Anda dapat melihat seluruh jawaban terkunci dengan filter Semua jawaban.' : 'Pilih filter lain untuk membaca jawaban.' }}</p>
            <a class="text-link" data-review-filter="semua" href="{{ \App\Support\PublicReference::url('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => 'semua']) }}">Lihat semua jawaban →</a>
        </div>
    @else
        <div class="qq-review-list">
        @foreach($cards as $card)
            @php
                $answer = $card['answer'];
                $item = $card['item'];
                $key = $item->version?->options?->firstWhere('is_correct', true);
            @endphp
            <article id="qq-review-answer-{{ \App\Support\PublicReference::value($answer) }}" class="qq-review-item qq-review-card" tabindex="-1">
                <div class="qq-review-card-top">
                    <span class="workspace-label">SOAL {{ $item->sort_order }} · {{ $item->subject_code_snapshot }}</span>
                    <span class="qq-review-state qq-review-state--{{ $card['kind'] }}"><span aria-hidden="true">{{ $card['kind'] === 'waktu_habis' ? '◷' : ($card['kind'] === 'salah' ? '×' : '✓') }}</span> {{ $card['kind'] === 'waktu_habis' ? 'Waktu habis / tidak terjawab' : ($card['kind'] === 'salah' ? 'Salah' : 'Benar') }}</span>
                </div>
                <h3>{{ $item->version?->body }}</h3>
                <x-question-version-media :version="$item->version" media-slot="stem" domain="qq" :attempt="$attempt" :item="$item" />
                <p><strong>Jawaban Anda:</strong> {{ $answer->answer_label ?? '—' }} · <strong>Kunci:</strong> {{ $key?->label ?? '—' }}</p>
                <ul class="qq-answers qq-answers--feedback qq-review-options" aria-label="Pilihan jawaban dan koreksi">
                @foreach($item->version?->options ?? [] as $option)
                    @php
                        $isCorrect = $key?->label === $option->label;
                        $isSelected = $answer->answer_label === $option->label;
                    @endphp
                    <li class="qq-answer-choice {{ $isCorrect ? 'qq-answer-choice--correct' : ($isSelected ? 'qq-answer-choice--incorrect' : '') }}">
                        <span class="qq-choice-marker" aria-hidden="true">{{ $isCorrect ? '✓' : ($isSelected ? '×' : '○') }}</span>
                        <span class="qq-letter">{{ $option->label }}</span>
                        <span class="qq-option-text">{{ $option->body }}<x-question-version-media :version="$item->version" :media-slot="'option_'.$option->label" domain="qq" :attempt="$attempt" :item="$item" /></span>
                        @if($isCorrect)
                            <span class="qq-choice-tag">{{ $isSelected ? 'Jawaban Anda · benar' : 'Kunci benar' }}</span>
                        @elseif($isSelected)
                            <span class="qq-choice-tag">Jawaban Anda · salah</span>
                        @endif
                    </li>
                @endforeach
                </ul>
                <div class="qq-explanation" aria-label="Pembahasan soal"><h3>Pembahasan</h3><p>{{ $item->version?->explanation }}</p>
                    <x-question-version-media :version="$item->version" media-slot="explanation" domain="qq" :attempt="$attempt" :item="$item" />
                </div>
                @if($card['eligible'])
                    <div class="qq-review-mark">
                        <span class="qq-review-mark-status" role="status">{{ $card['reviewed'] ? 'Sudah Anda baca' : 'Belum ditandai dibaca' }}</span>
                        <form method="POST" action="{{ \App\Support\PublicReference::url($card['reviewed'] ? 'member.quick-quizzes.review.unmark' : 'member.quick-quizzes.review.mark', ['attempt' => $attempt, 'answer' => $answer]) }}">
                            @csrf
                            <input type="hidden" name="filter" value="{{ $filter }}">
                            <button class="button {{ $card['reviewed'] ? 'button-outline' : 'button-primary' }}" type="submit">{{ $card['reviewed'] ? 'Batalkan tanda' : 'Tandai sudah saya baca' }}</button>
                        </form>
                    </div>
                @endif
            </article>
        @endforeach
        </div>
    @endif
</section>
</div>
