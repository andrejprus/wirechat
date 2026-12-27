@props([
    'name',
    'mirror' => false,
    'stroke' => '1.7',
    'bare' => false,
])

{{-- The picture of a button. Decorative: the text or the accessible name of the button says what it does.
     "bare" leaves the size and the margin to the caller. --}}
<svg {{ $attributes->class(['wc-glyph' => ! $bare, 'rtl:-scale-x-100' => $mirror]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" data-glyph="{{ $name }}">
    <path d="{{ $path }}" />
</svg>
