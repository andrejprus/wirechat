@if ($floatingEmojiPicker) @teleport('body') @endif

    <section wire:ignore  x-cloak x-show="openEmojiPicker"
             @click.outside="openEmojiPicker=false"

        @if ($floatingEmojiPicker)
         x-anchor.top-start.offset.8="footer"
             dusk="floating-emojipicker"

             @else
        x-transition:enter="wc-enter"
        x-transition:enter-start="motion-safe:translate-y-full" x-transition:enter-end="translate-y-0"
        x-transition:leave="wc-leave" x-transition:leave-start="translate-y-0"
        x-transition:leave-end="motion-safe:translate-y-full"
             dusk="docked-emojipicker"
        @endif
        @class([
                "wc-popup origin-bottom [--wc-popup-shift:0.75rem] max-w-[min(32rem,calc(100vw-10px))] h-[min(450px,60dvh)] xl:h-[min(520px,60dvh)] z-50 wc-shadow-raised  bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] rounded-xl"=>$floatingEmojiPicker,
                "relative min-w-full  border-b  h-[min(24rem,50dvh)] border-[var(--wc-light-primary)] dark:border-[var(--wc-dark-primary)] dark:[--wc-picker-background:var(--wc-dark-secondary)]"=>!$floatingEmojiPicker,
                "wc-emoji-panel w-full flex inset-x-auto py-2 sm:px-4 py-1.5  "])>

        @include('wirechat::livewire.chat.partials.emoji-catalog', ['pickerDusk' => 'emoji-picker'])
    </section>

@if ($floatingEmojiPicker) @endteleport @endif
