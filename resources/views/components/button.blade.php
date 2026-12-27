@props([
    'type' => 'button',
    'variant' => 'default',
    'size' => 'base',
    'outline' => true,
    'fullWidth' => false,
])


<button type="{{ $type }}" {{ $attributes->class([
    'inline-flex items-center justify-center gap-1 transition-all rounded-lg font-medium focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-zinc-900 disabled:cursor-not-allowed disabled:opacity-60' => $variant !== 'link',
    'inline-flex items-center' => $variant === 'link',
    match (true) {
        $variant === 'link', $size === 'link' => 'text-sm',
        $size === 'sm' => 'px-4 py-2  text-sm',
        $size === 'base' => 'px-4 py-2.5 text-sm',
        default => 'px-4 py-3 text-sm',
    },
    match ($variant) {
        'primary' => 'wc-gradient bg-[var(--primary-600)] text-white hover:bg-[var(--primary-700)]',
        'secondary' => 'wc-gradient-neutral text-gray-900 border border-zinc-200 dark:border-zinc-600/70 dark:text-white bg-white dark:bg-zinc-800/80 hover:bg-zinc-100/60 dark:hover:bg-zinc-800/90',
        'filled' => 'wc-gradient-neutral text-gray-900   dark:text-white bg-zinc-200/60 dark:bg-zinc-800/60   hover:bg-zinc-100/60  dark:hover:bg-zinc-800/90',
        'outline' => 'border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-transparent text-gray-900 dark:text-white hover:bg-[var(--wc-light-secondary)]/60 dark:hover:bg-[var(--wc-dark-secondary)]/60',
        'link' => 'rounded-none p-0 font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)] hover:underline',
        'subtle' => ' bg-transparent text-gray-600 dark:text-gray-400 hover:bg-zinc-300/60 dark:hover:bg-zinc-800/60',
        default => 'wc-gradient-neutral text-gray-900 border  border-zinc-200 dark:border-zinc-600/70 dark:text-white shadow-xs dark:shadow-none dark:bg-zinc-800/80  hover:bg-zinc-100/60 dark:hover:bg-zinc-800/90',
    },
    'w-full' => $fullWidth,
    'justify-center' => $fullWidth && $variant === 'link',
]) }}>
    {{ $slot }}
</button>
