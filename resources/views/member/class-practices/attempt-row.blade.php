<x-member.history-row class="workspace-line class-practice-attempt"
    :title="$showPracticeName ? ($attempt->practice?->title ?? 'Latihan Kelas') : 'Percobaan '.$attempt->attempt_number"
    :meta="($showPracticeName ? 'Percobaan '.$attempt->attempt_number.' · ' : '').(($attempt->finished_at ?? $attempt->started_at)?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '—').' WIB'"
    :status="$attempt->status" :active="$attempt->status === 'in_progress'"
    :score="$attempt->status === 'in_progress' ? null : number_format((float)$attempt->score_percent,2,',','.').'%'"
    :score-detail="$attempt->correct_count.' benar · '.$attempt->answered_count.'/'.$attempt->total_questions.' dijawab'"
    :href="$attempt->status === 'in_progress' ? \App\Support\PublicReference::url('member.class-practices.take',[$class,$attempt]) : \App\Support\PublicReference::url('member.class-practices.result',[$class,$attempt])" />
