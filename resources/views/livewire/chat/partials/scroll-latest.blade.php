{{-- Outside the message list: it stays in place while the history scrolls and pages. --}}
<div x-data="wirechatScrollLatest" class="relative z-50 h-0" wire:key="scroll-latest">
    <button type="button" dusk="scroll-latest" x-cloak x-show="shown()" x-on:click="go()" x-bind:disabled="busy"
        data-label="{{ __('wirechat::chat.history.latest') }}" data-new-label="{{ __('wirechat::chat.history.latest_new') }}"
        x-bind:aria-label="label($el)" x-bind:title="label($el)" aria-label="{{ __('wirechat::chat.history.latest') }}"
        class="wc-shadow absolute bottom-3 end-3 grid size-10 cursor-pointer place-items-center rounded-full border border-zinc-200 bg-white text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-progress dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
        <span x-cloak x-show="$wire.unreadBelow > 0" x-text="badge()" aria-hidden="true" dusk="scroll-latest-count"
            class="wc-gradient absolute -top-2 min-w-5 rounded-full bg-primary-600 px-1.5 py-0.5 text-center text-[11px] font-semibold leading-none text-white tabular-nums"></span>
    </button>
</div>
