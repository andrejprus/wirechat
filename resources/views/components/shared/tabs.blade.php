{{-- The tabs of shared media: the arrows, Home and End move between them. Stays at the top of the scrolling box. --}}
@props(['label'])
<div role="tablist" aria-label="{{ $label }}" x-on:keydown="move($event)"
    {{ $attributes->class('sticky top-0 z-10 flex gap-1 overflow-x-auto border-b border-zinc-200 bg-[var(--wc-light-primary)] px-2 dark:border-zinc-700 dark:bg-[var(--wc-dark-secondary)]') }}>
    {{ $slot }}
</div>
