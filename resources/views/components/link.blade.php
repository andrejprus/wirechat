@props([
    'icon' => null,
    'iconClass' => null,
    'iconMirror' => false,
])
<a {{ $attributes }}>@if ($icon)<x-wirechat::glyph :name="$icon" :mirror="$iconMirror" :class="$iconClass" />{{ ' ' }}@endif{{ $slot }}</a>