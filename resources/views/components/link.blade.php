{{-- Every link of the package. --}}
@props([
    'icon' => null,
    'iconClass' => null,
])
<a {{ $attributes }}>@if ($icon)<x-wirechat::glyph :name="$icon" :class="$iconClass" />@endif{{ $slot }}</a>