@props(['label', 'value', 'icon' => null])

<div class="rounded-xl border border-zinc-200 dark:border-zinc-700 border-dashed p-3 flex flex-col">
    <p class="flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">@if ($icon)<x-wirechat::glyph :name="$icon" />@endif{{ $label }}</p>
    <p class="mt-2 text-sm font-medium">{{ $value }}</p>
</div>
