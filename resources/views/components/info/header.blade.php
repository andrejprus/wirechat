{{-- The sticky title bar of an info panel. Its height is what the shared media tabs stick below. --}}
{{-- With "back" the panel was opened from another one, and the button returns to it. --}}
@props(['title', 'titleId', 'back' => false])
<div class="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 bg-[var(--wc-light-secondary)] px-3 dark:bg-[var(--wc-dark-primary)]">
    <button type="button" aria-label="{{ __($back ? 'wirechat::chat.accessibility.back' : 'wirechat::chat.accessibility.close') }}" wire:click="$dispatch('closeChatDrawer')"
        class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full outline-hidden transition-colors hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
        @if ($back)
            <x-wirechat::glyph name="previous" :mirror="true" class="me-0! size-5!" />
        @else
            <x-wirechat::icons.x class="size-5" />
        @endif
    </button>
    <h3 data-wc-dialog-title id="{{ $titleId }}" class="min-w-0 truncate text-[15px] font-semibold dark:text-white">{{ $title }}</h3>
</div>
