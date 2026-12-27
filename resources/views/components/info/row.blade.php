{{-- A full width row of a card: a setting, or with danger a destructive action. --}}
@props(['danger' => false])
<button type="button" {{ $attributes->class([
    'flex min-h-12 w-full cursor-pointer items-center gap-3 px-4 py-2 text-start outline-hidden transition-colors hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 disabled:cursor-wait disabled:opacity-60 dark:hover:bg-zinc-700/60',
    'text-zinc-900 dark:text-white' => ! $danger,
    'text-red-700 dark:text-red-400' => $danger,
]) }}>
    {{ $slot }}
</button>
