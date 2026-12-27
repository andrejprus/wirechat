{{-- Always there: it holds the dialogs, and the pin question for a chat without pins yet. --}}
<div data-wc-pins x-data="wirechatPins" data-for-all="{{ $pinState['forAll'] ? '1' : '0' }}"
    data-ask="{{ $conversation->isPrivate() && ! $conversation->isSelf() && $pinState['forAll'] ? '1' : '0' }}"
    x-on:wc-pin="ask($event)" class="relative z-10">
    @if ($pinned = $currentPin)
        <div dusk="pinned-bar" class="wc-gradient-surface flex items-center gap-2 border-b border-zinc-200 bg-white px-3 py-1.5 dark:border-zinc-700 dark:bg-zinc-900">
            <span aria-hidden="true" class="h-8 w-0.5 shrink-0 rounded-full bg-primary-500"></span>
            <div class="min-w-0 flex-1">
                <x-wirechat::button variant="plain" data-wc-pinned="{{ $pinned->id }}" dusk="pinned-current" wire:click="showNextPin"
                    class="flex w-full min-w-0 cursor-pointer items-center gap-2 rounded-md text-start focus-visible:ring-2 focus-visible:ring-primary-500">
                    @if ($pinned->attachment && ! $attachmentsHidden && str_starts_with((string) $pinned->attachment->mime_type, 'image/'))
                        <img src="{{ $pinned->attachment->url }}" alt="" loading="lazy" class="size-8 shrink-0 rounded object-cover">
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-primary-600 dark:text-primary-400">{{ __('wirechat::chat.pins.title') }}</span>
                        <span class="block truncate text-sm text-zinc-700 dark:text-zinc-200">{{ $currentPinLabel }}</span>
                    </span>
                </x-wirechat::button>
            </div>
            <x-wirechat::button variant="plain" dusk="pinned-list-button" x-on:click="showList()" aria-label="{{ __('wirechat::chat.pins.all') }}" title="{{ __('wirechat::chat.pins.all') }}"
                class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800">
                <x-wirechat::icons.list-bullet class="size-5" />
            </x-wirechat::button>
        </div>
    @endif

    <dialog wire:ignore.self x-ref="list" dusk="pinned-list" x-on:close="closed()" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.pins.all') }}"
        class="wc-gradient-surface m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-3 dark:border-zinc-700">
            <h2 class="text-sm font-semibold">{{ __('wirechat::chat.pins.all') }}</h2>
            <x-wirechat::button variant="plain" x-on:click="close()" icon="x" class="min-h-10 cursor-pointer rounded-lg px-3 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('wirechat::chat.pins.close') }}</x-wirechat::button>
        </div>
        <ul class="max-h-[50vh] overflow-y-auto p-2">
            @foreach ($pinnedMessages as $pinned)
                <li wire:key="pinned-item-{{ $pinned->id }}" class="flex items-center gap-2 py-1">
                    <x-wirechat::button variant="plain" dusk="pinned-item" data-wc-pinned="{{ $pinned->id }}" x-on:click="open($el)"
                        class="min-w-0 flex-1 cursor-pointer rounded-lg p-2 text-start text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        <x-wirechat::glyph name="pin" />
                        <span class="block text-xs font-semibold text-zinc-500 dark:text-zinc-400">{{ $pinned->sendable?->wirechat_name }}</span>
                        <span class="line-clamp-2 wrap-anywhere">{{ $pinLabels[$pinned->id] }}</span>
                    </x-wirechat::button>
                    @if (in_array($pinned->id, $pinState['mine'], true) || $pinState['forAll'])
                        <x-wirechat::button variant="plain" dusk="pinned-unpin" wire:click="unpinMessage({{ json_encode(encrypt($pinned->id)) }})" icon="unpin"
                            class="min-h-10 shrink-0 cursor-pointer rounded-lg px-2 text-sm text-primary-600 hover:bg-zinc-100 dark:text-primary-400 dark:hover:bg-zinc-800">{{ __('wirechat::chat.pins.unpin') }}</x-wirechat::button>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($pinState['forAll'] || $pinState['mine'] !== [])
            <div class="border-t border-zinc-200 p-2 text-center dark:border-zinc-700">
                <x-wirechat::button variant="plain" dusk="pinned-unpin-all" x-on:click="unpinAll()" icon="unpin"
                    class="min-h-11 cursor-pointer rounded-lg px-4 text-sm font-semibold text-red-600 hover:bg-zinc-100 dark:text-red-400 dark:hover:bg-zinc-800">{{ __('wirechat::chat.pins.unpin_all') }}</x-wirechat::button>
            </div>
        @endif
    </dialog>

    <dialog wire:ignore.self x-ref="question" dusk="pin-dialog" x-on:close="closed()" x-on:click="closeOnBackdrop($event)" aria-label="{{ __('wirechat::chat.pins.heading') }}"
        class="wc-gradient-surface m-auto w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-zinc-200 bg-white p-4 text-zinc-900 wc-shadow-raised backdrop:bg-black/50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
        <h2 class="text-sm font-semibold">{{ __('wirechat::chat.pins.heading') }}</h2>
        <x-wirechat::label class="mt-3 flex min-h-11 cursor-pointer items-center gap-2 text-sm">
            <x-wirechat::input type="checkbox" x-model="forBoth" dusk="pin-for-both" class="size-5 rounded accent-primary-500" />
            {{ __('wirechat::chat.pins.also_for', ['name' => $receiver?->wirechat_name ?? __('wirechat::chat.labels.user')]) }}
        </x-wirechat::label>
        <div class="mt-3 flex justify-end gap-2">
            <x-wirechat::button variant="plain" x-on:click="close()" icon="x" class="min-h-11 cursor-pointer rounded-lg px-4 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ __('wirechat::chat.pins.cancel') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" dusk="pin-confirm" x-on:click="confirm()" icon="pin" class="wc-gradient min-h-11 cursor-pointer rounded-lg bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">{{ __('wirechat::chat.pins.pin') }}</x-wirechat::button>
        </div>
    </dialog>
</div>
