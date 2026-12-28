@if ($floatingEmojiPicker) @teleport('body') @endif

    <section wire:ignore  x-cloak x-show="openEmojiPicker"
             @click.outside="openEmojiPicker=false"

        @if ($floatingEmojiPicker)
         x-anchor.top-start.offset.8="footer"
         x-transition:enter="transition ease-out duration-180 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-90"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-180 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-90"
             dusk="floating-emojipicker"

             @else
        x-transition:enter="transition  ease-out duration-180 transform"
        x-transition:enter-start=" translate-y-full" x-transition:enter-end=" translate-y-0"
        x-transition:leave="transition ease-in duration-180 transform" x-transition:leave-start=" translate-y-0"
        x-transition:leave-end="translate-y-full"
             dusk="docked-emojipicker"
        @endif
        @class([
                "max-w-[min(32rem,calc(100vw-10px))] h-[min(450px,60dvh)] xl:h-[min(520px,60dvh)] z-50 wc-shadow-raised  bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] rounded-xl"=>$floatingEmojiPicker,
                "relative min-w-full  border-b  h-[min(24rem,50dvh)] border-[var(--wc-light-primary)] dark:border-[var(--wc-dark-primary)] "=>!$floatingEmojiPicker,
                "wc-emoji-panel w-full flex inset-x-auto py-2 sm:px-4 py-1.5  "])>

        {{-- A teleported picker can outlive the composer during a history or page swap. --}}
        <template x-if="$data.emojiPickerMounted === true">
            <emoji-picker dusk="emoji-picker" @emoji-click="insertEmoji($event.detail.unicode)"
                x-init="configureEmojiPicker($el, @js($emojiPickerI18n))"
                data-source="{{ asset('vendor/wirechat/emoji/data.json') }}"
                class="wc-emoji-picker flex h-full rounded-xl"
                x-bind:class="$data.emojiPickerState !== 'ready' && 'invisible'"></emoji-picker>
        </template>

        <div x-cloak x-show="$data.emojiPickerState === 'loading'" data-wc-emoji-loading
            class="wc-delay-in absolute inset-0 flex items-center justify-center">
            <x-wirechat::loading-spin :announce="true" class="!size-8" />
        </div>
        <div x-cloak x-show="$data.emojiPickerState === 'failed'" data-wc-emoji-failed role="alert"
            class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center text-sm text-zinc-500 dark:text-zinc-400">
            <p>{{ $emojiPickerI18n['networkErrorMessage'] }}</p>
            <x-wirechat::button size="sm" icon="reset" x-on:click="$data.prepareEmojiPicker?.()">{{ __('wirechat::shared.retry') }}</x-wirechat::button>
        </div>
    </section>

@if ($floatingEmojiPicker) @endteleport @endif
