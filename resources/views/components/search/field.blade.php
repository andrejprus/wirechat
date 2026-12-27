{{-- A search field with its magnifier. Attributes go to the input. "clear" needs clearText() and `q` around it. --}}
@props(['label', 'placeholder' => null, 'clear' => false])
<div class="relative min-w-0 flex-1">
    <x-wirechat::glyph name="search" class="pointer-events-none absolute start-3 top-1/2 me-0! -translate-y-1/2 text-zinc-500 dark:text-zinc-400" />
    <input {{ $attributes->class(['min-h-11 w-full rounded-full border-0 bg-zinc-100 ps-10 text-base text-zinc-900 outline-hidden focus:ring-2 focus:ring-primary-500 dark:bg-zinc-800 dark:text-white', $clear ? 'pe-11 [&::-webkit-search-cancel-button]:appearance-none' : 'pe-4']) }}
        type="search" maxlength="100" aria-label="{{ $label }}" placeholder="{{ $placeholder ?? $label }}" autocomplete="off">
    @if ($clear)
        <x-wirechat::shared.icon-button glyph="x" :label="__('wirechat::search.clear_text')" x-show="q" x-cloak x-on:click="clearText()" dusk="search-clear-text" class="absolute end-0 top-0" />
    @endif
</div>
