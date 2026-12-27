{{-- Shown while a finger pulls up past the latest message. The header button does the same. --}}
<div x-data="wirechatNextUnread" class="pointer-events-none relative z-50 h-0" wire:key="next-unread">
    <p x-cloak x-show="pulled > 0" x-bind:style="{ opacity: progress() }" aria-hidden="true" dusk="next-unread-hint"
        class="wc-shadow absolute inset-x-0 bottom-3 mx-auto w-fit max-w-[90%] rounded-full border border-zinc-200 bg-white px-4 py-1.5 text-center text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
        <span x-show="!ready()">{{ __('wirechat::chat.next_unread.pull') }}</span>
        <span x-show="ready()">{{ __('wirechat::chat.next_unread.release') }}</span>
    </p>
</div>
