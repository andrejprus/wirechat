{{-- A teleported picker can outlive the composer during a history or page swap. --}}
<template x-if="$data.emojiPickerMounted === true">
    <emoji-picker dusk="{{ $pickerDusk }}" @emoji-click="insertEmoji($event.detail.unicode)"
        @if ($emojiLabelsInFooter ?? false)
            x-init="configureEmojiPicker($el)"
        @else
            {{-- Published footers can still include this partial without the shared attribute. --}}
            x-init="configureEmojiPicker($el, @js($emojiPickerI18n))"
        @endif
        data-source="{{ asset('vendor/wirechat/emoji/'.($emojiData ?? 'data.json')) }}"
        @if ($emojiLocale ?? null) locale="{{ $emojiLocale }}" @endif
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
