{{-- One tile of the row under the name. --}}
@props(['label'])
<button type="button" {{ $attributes->class('flex min-h-14 w-full min-w-0 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl bg-[var(--wc-light-primary)] px-1 py-2 text-xs font-medium text-primary-700 outline-hidden transition-colors hover:bg-primary-50 focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-[var(--wc-dark-secondary)] dark:text-primary-300 dark:hover:bg-zinc-700') }}>
    {{ $slot }}
    <span class="max-w-full text-center leading-tight wrap-anywhere">{{ $label }}</span>
</button>
