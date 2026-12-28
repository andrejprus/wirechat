{{-- A list or a section with nothing in it: a picture, what it is and, where it helps, what to try.
     "compact" is for pickers and short places inside a form. --}}
@props(['icon' => 'inbox', 'title' => null, 'hint' => null, 'compact' => false])

<div {{ $attributes->class(['wc-empty', 'wc-empty-compact' => $compact]) }}>
    <span class="wc-empty-art"><x-wirechat::glyph :name="$icon" bare class="wc-empty-icon" /></span>
    <p class="wc-empty-title">{{ $title ?? $slot }}</p>
    @if ($hint)
        <p class="wc-empty-hint">{{ $hint }}</p>
    @endif
</div>
