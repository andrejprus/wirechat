<div role="separator" aria-label="{{ __('wirechat::chat.history.unread') }}" dusk="unread-divider" data-wc-unread
    class="my-1 flex w-full basis-full items-center gap-3 text-xs font-medium">
    <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
    <x-wirechat::wallpaper-chip class="rounded-full px-2.5 py-0.5 text-primary-600 dark:text-primary-400">{{ __('wirechat::chat.history.unread') }}</x-wirechat::wallpaper-chip>
    <span aria-hidden="true" class="h-px grow bg-[var(--wc-chip-mark)]"></span>
</div>
