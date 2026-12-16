@props(['value'])
@php
    $key = strtoupper((string) $value);
    $labels = ['UNREVIEWED'=>['Belum ditinjau','neutral'], 'NEEDS_REVISION'=>['Perlu revisi','warning'], 'REVIEWED_INTERNAL'=>['Ditinjau internal','success'], 'STALE'=>['Perlu tinjau ulang','warning'], 'DRAFT'=>['Draft','neutral'], 'PUBLISHED'=>['Diterbitkan','success'], 'ARCHIVED'=>['Diarsipkan','neutral'], 'IN_PROGRESS'=>['Sedang dikerjakan','info'], 'COMPLETED'=>['Selesai','success'], 'TIMED_OUT'=>['Waktu habis','neutral'], 'ACTIVE'=>['Sedang dikerjakan','info'], 'ABANDONED'=>['Terhenti','neutral']];
    $isAttempt = in_array($key, ['IN_PROGRESS', 'COMPLETED', 'TIMED_OUT', 'ACTIVE', 'ABANDONED'], true);
    $presentation = $labels[$key] ?? ['—','neutral'];
@endphp
<span class="f5-status f5-status--{{ $presentation[1] }}" title="{{ $isAttempt ? $presentation[0] : $key }}">{{ $presentation[0] }}</span>
