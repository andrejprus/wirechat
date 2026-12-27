<div class="flex h-full min-h-0 flex-col bg-white dark:bg-zinc-900">
    <div aria-hidden="true" class="flex h-16 shrink-0 items-center gap-5 border-b border-zinc-200 bg-zinc-50 p-5 motion-safe:animate-pulse dark:border-zinc-700 dark:bg-zinc-900">
        <div class="size-9 shrink-0 rounded-full bg-zinc-100 dark:bg-zinc-800"></div>
        <div class="h-4 w-72 rounded-xl bg-zinc-100 dark:bg-zinc-800"></div>
        <div class="ms-auto h-9 w-2 rounded-full bg-zinc-100 dark:bg-zinc-800"></div>
    </div>

    <div class="flex min-h-0 flex-1 flex-col items-center">
        <div aria-hidden="true" class="mt-12 h-9 w-48 rounded-xl bg-zinc-100 motion-safe:animate-pulse dark:bg-zinc-800"></div>
        <div class="m-auto">
            <x-wirechat::loading-spin :announce="true" />
        </div>
    </div>

    <div aria-hidden="true" class="flex h-16 shrink-0 items-center gap-3 border-t border-zinc-200 bg-zinc-50 p-4 motion-safe:animate-pulse dark:border-zinc-700 dark:bg-zinc-900">
        <span class="size-9 rounded-full bg-zinc-100 dark:bg-zinc-800"></span>
        <span class="h-9 w-7 rounded-full bg-zinc-100 dark:bg-zinc-800"></span>
        <div class="h-8 flex-1 rounded-xl bg-zinc-100 dark:bg-zinc-800"></div>
        <span class="size-9 rounded-full bg-zinc-100 dark:bg-zinc-800"></span>
    </div>
</div>
