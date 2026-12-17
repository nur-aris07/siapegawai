@extends('layouts.workspace')
@section('title','Mengerjakan '.$attempt->practice->title)
@section('content')
<div class="member-exam-heading f5-task-heading"><div><a class="task-back" href="{{ \App\Support\PublicReference::url('member.class-practices.index',$class) }}">← Latihan Kelas</a><h1>{{ $attempt->practice->title }}</h1><p>Percobaan {{ $attempt->attempt_number }} · <span id="member-answered-label">{{ $answers->filter(fn($a)=>$a->answer_label!==null)->count() }}</span> dari {{ $items->count() }} dijawab</p></div><div class="timer"><strong id="member-countdown" data-expires="{{ $attempt->expires_at->timestamp }}" data-server-now="{{ now()->timestamp }}">--:--</strong></div></div>
<section class="member-exam" id="member-exam" data-save-url="{{ \App\Support\PublicReference::url('member.class-practices.save',[$class,$attempt]) }}" data-result-url="{{ \App\Support\PublicReference::url('member.class-practices.result',[$class,$attempt]) }}">
<div class="member-exam-pane"><div class="member-exam-toolbar f5-task-status"><span id="member-topic">Soal 1 dari {{ $items->count() }}</span><span id="member-save-status" role="status" aria-live="polite">Jawaban tersimpan</span><button class="member-retry-save" id="member-retry-save" type="button" hidden>Coba simpan lagi</button></div>
@foreach($items as $n=>$item)
@php($saved=$answers->get($item->id))
<section class="member-question" data-member-question="{{ $n }}" data-item-id="{{ \App\Support\PublicReference::value($item) }}" @if($n!==0) hidden @endif>
<div class="member-question-meta">{{ $item->subject_code_snapshot ?? 'MATERI' }}<span class="f5-duplicate-progress"> · Soal {{ $n+1 }} dari {{ $items->count() }}</span></div>
<h2 tabindex="-1">{{ $item->version?->body }}</h2><x-question-version-media :version="$item->version" media-slot="stem" domain="class" :attempt="$attempt" :item="$item" :class-id="$class->id" />
<div class="member-options" role="radiogroup" aria-label="Pilihan jawaban soal {{ $n+1 }}">
@foreach($item->version?->options ?? [] as $choice)
<label class="member-option"><input type="radio" name="answer_{{ \App\Support\PublicReference::value($item) }}" value="{{ $choice->label }}" @checked($saved?->answer_label===$choice->label)><span class="member-option-letter">{{ $choice->label }}</span><span>{{ $choice->body }}<x-question-version-media :version="$item->version" :media-slot="'option_'.$choice->label" domain="class" :attempt="$attempt" :item="$item" :class-id="$class->id" /></span></label>
@endforeach
</div></section>
@endforeach
<div class="member-exam-actions"><div class="member-action-group"><button class="button button-outline" type="button" id="member-prev">← Sebelumnya</button><button class="button button-primary" type="button" id="member-next">Berikutnya →</button></div><label class="member-flag"><input type="checkbox" id="member-flag" aria-label="Tandai untuk ditinjau"><span class="f5-flag-desktop">Tandai untuk ditinjau</span><span class="f5-flag-mobile" aria-hidden="true">Tandai</span></label></div></div>
<aside class="member-exam-aside f5-task-navigator"><details open data-f5-navigator><summary><span class="f5-nav-label">Nomor soal & kumpulkan</span><span class="f5-nav-count"><span id="member-answered-side">{{ $answers->filter(fn($a)=>$a->answer_label!==null)->count() }}</span> dari {{ $items->count() }} dijawab</span></summary><div class="member-number-grid" aria-label="Navigasi nomor soal">@foreach($items as $n=>$item)<button type="button" data-member-nav="{{ $n }}" data-flagged="{{ $answers->get($item->id)?->flagged ? '1' : '0' }}" aria-label="Soal {{ $n+1 }}">{{ $n+1 }}</button>@endforeach</div><p class="member-aside-tip">Jawaban tersimpan otomatis selama koneksi tersedia.</p>
<form id="member-submit-form" method="POST" action="{{ \App\Support\PublicReference::url('member.class-practices.submit',[$class,$attempt]) }}">@csrf<button type="submit" class="button button-primary member-submit">Kumpulkan jawaban →</button></form></details></aside>
</section><p class="member-disclaimer">Latihan kelas memakai durasi seluruh sesi. Kunci dan pembahasan tidak ditampilkan sebelum sesi selesai.</p>
@endsection
