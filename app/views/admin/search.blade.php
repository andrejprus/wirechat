<div class="flex min-h-10 items-center rounded-lg border border-zinc-300 bg-white ps-3 focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-950">
    <x-wirechat::glyph name="search" bare class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
    <x-wirechat::search-input :label="$label" class="min-w-0 bg-transparent py-2 text-sm" maxlength="100" />
</div>
