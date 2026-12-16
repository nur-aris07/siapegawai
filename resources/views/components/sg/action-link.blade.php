@props(['href'=>null,'type'=>'button','arrow'=>false,'danger'=>false,'disabled'=>false,'confirm'=>false])
@php
    $classes = 'sg-action-link'.($danger?' sg-action-link--danger':'');
@endphp
@if($href !== null)
<a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}@if($arrow) <span aria-hidden="true">→</span>@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->class($classes) }} @disabled($disabled) @if($confirm) data-sg-confirm-action @endif>{{ $slot }}@if($arrow) <span aria-hidden="true">→</span>@endif</button>
@endif
