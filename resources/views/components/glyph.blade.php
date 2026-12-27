@props([
    'name',
    'mirror' => false,
])

{{-- The picture of a button. Decorative: the text or the accessible name of the button says what it does. --}}
<svg {{ $attributes->class(['wc-glyph', 'rtl:-scale-x-100' => $mirror]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-glyph="{{ $name }}">
    <path d="{{ $path }}" />
</svg>
