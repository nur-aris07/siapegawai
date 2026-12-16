@props(['variant'=>'secondary','href'=>null,'type'=>'submit','compact'=>false,'disabled'=>false,'confirm'=>false])
@php
    $variant = in_array($variant,['primary','secondary','destructive'],true) ? $variant : 'secondary';
    $classes = 'button '.($variant==='primary'?'button-primary':'button-outline').($compact?' button-compact':'').' sg-button sg-button--'.$variant;
@endphp
@if($href !== null)
<a href="{{ $href }}" {{ $attributes->class($classes)->merge(['data-sg-variant'=>$variant]) }}>{{ $slot }}</a>
@else
<button type="{{ $type }}" {{ $attributes->class($classes)->merge(['data-sg-variant'=>$variant]) }} @disabled($disabled) @if($confirm || $variant==='destructive') data-sg-confirm-action @endif>{{ $slot }}</button>
@endif
