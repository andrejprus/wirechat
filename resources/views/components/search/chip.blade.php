{{-- A choice of a search: a type, a period, a sender. --}}
@props(['glyph'])
<button type="button" {{ $attributes->class('wc-gradient-pressed inline-flex min-h-9 max-w-full shrink-0 cursor-pointer items-center gap-1 whitespace-nowrap rounded-full border border-zinc-200 px-3 text-xs text-zinc-700 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 aria-pressed:border-primary-600 aria-pressed:bg-primary-600 aria-pressed:text-white dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:aria-pressed:text-white pointer-coarse:min-h-11') }}>
    <x-wirechat::glyph :name="$glyph" class="me-0!" />{{ $slot }}
</button>
