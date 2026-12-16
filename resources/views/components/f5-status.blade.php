@props(['value'])
@php
    $key = strtoupper((string) $value);
    $labels = ['UNREVIEWED'=>['Belum ditinjau','neutral'], 'NEEDS_REVISION'=>['Perlu revisi','warning'], 'REVIEWED_INTERNAL'=>['Ditinjau internal','success'], 'STALE'=>['Perlu tinjau ulang','warning'], 'DRAFT'=>['Draft','neutral'], 'PUBLISHED'=>['Diterbitkan','success'], 'ARCHIVED'=>['Diarsipkan','neutral']];
    $presentation = $labels[$key] ?? ['—','neutral'];
@endphp
<span class="f5-status f5-status--{{ $presentation[1] }}" title="{{ $key }}">{{ $presentation[0] }}</span>
