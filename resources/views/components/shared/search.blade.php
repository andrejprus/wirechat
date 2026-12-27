{{-- Narrows the list of files by name. --}}
@props(['label'])
<div {{ $attributes->class('relative px-3 pt-3') }}>
    <x-wirechat::glyph name="search" class="pointer-events-none absolute start-6 top-1/2 me-0! -translate-y-1/4 text-zinc-500 dark:text-zinc-400" />
    <input type="search" x-model="q" x-on:input="typed()" maxlength="100" dusk="shared-file-search" placeholder="{{ $label }}" aria-label="{{ $label }}" autocomplete="off"
        class="min-h-11 w-full rounded-lg border border-zinc-200 bg-white ps-10 pe-3 text-base text-zinc-900 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
</div>
