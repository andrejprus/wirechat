@props(['icon'])

<span {{ $attributes->class('wc-icon-box rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300') }}><x-wirechat::glyph :name="$icon" /></span>
