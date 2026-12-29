@props(['tone' => 'muted', 'icon' => null])

<span {{ $attributes->class([
    'inline-flex max-w-full min-w-0 items-center gap-1 whitespace-nowrap rounded-md px-1.5 py-0.5 text-xs font-medium',
    match ($tone) {
        'danger' => 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
        'warning' => 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
        'success' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
        'accent' => 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-200',
        default => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
    },
]) }}>@if ($icon)<x-wirechat::glyph :name="$icon" />@endif<span class="wc-cut">{{ $slot }}</span></span>
