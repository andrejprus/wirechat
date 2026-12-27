{{-- The one look of every failure: picture, title, explanation and what to do next. --}}
@props([
    'icon' => 'warning',
    'title' => null,
    'text' => null,
    'code' => null,
    'size' => 'page',
])
<div data-wc-error="{{ $size }}" {{ $attributes->class(['wc-error', 'wc-error-'.$size]) }}>
    <span class="wc-error-art wc-gradient" aria-hidden="true">
        <x-wirechat::glyph :name="$icon" class="wc-error-icon" />
    </span>
    <div class="wc-error-copy">
        @if ($code !== null)
            <p class="wc-error-code">{{ $code }}</p>
        @endif
        @if ($title !== null)
            @if ($size === 'page')
                <h1 class="wc-error-title">{{ $title }}</h1>
            @else
                <p class="wc-error-title">{{ $title }}</p>
            @endif
        @endif
        @if ($text !== null)
            <p class="wc-error-text">{{ $text }}</p>
        @endif
    </div>
    @if (trim($slot) !== '')
        <div class="wc-error-actions">{{ $slot }}</div>
    @endif
</div>
