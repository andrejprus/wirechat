{{-- What was unread starts above the loaded messages. --}}
<div class="relative z-[9] h-0" wire:key="first-unread">
    <x-wirechat::button variant="plain" dusk="first-unread" wire:click="openFirstUnread" wire:loading.attr="disabled" wire:target="openFirstUnread"
        class="wc-shadow absolute inset-x-0 top-12 mx-auto flex min-h-9 w-fit max-w-[90%] cursor-pointer items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-4 py-1.5 text-center text-xs font-medium text-primary-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-progress dark:border-zinc-700 dark:bg-zinc-800 dark:text-primary-400 dark:hover:bg-zinc-700">
        <x-wirechat::icons.chevron-up-bold class="size-4 shrink-0" />
        {{ __('wirechat::chat.history.first_unread') }}
    </x-wirechat::button>
</div>
