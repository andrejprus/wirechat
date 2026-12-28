@props(['label', 'value'])

<div class="rounded-xl border border-zinc-200 dark:border-zinc-700 border-dashed p-3 flex flex-col">
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
    <p class="mt-2 text-sm font-medium">{{ $value }}</p>
</div>
