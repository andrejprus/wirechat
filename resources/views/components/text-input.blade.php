@props(['variant' => 'boxed'])
<x-wirechat::input {{ $attributes->class($variant === 'tall'
    ? 'h-11 w-full min-w-0 rounded-lg border border-zinc-300 bg-transparent px-3 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600'
    : 'wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white') }} />
