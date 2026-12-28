{{-- The message a reply answers: who replied to whom, and the quoted text, photo or video. --}}
<div @if ($hasDropdownMessageActions) data-wc-message-content @endif @class([
    'max-w-fit   flex flex-col gap-y-2',
    'ml-auto' => $belongsToAuth,
])>

    <x-wirechat::wallpaper-chip tag="p" @class(['w-fit rounded-xl px-2.5 py-0.5 text-xs', 'self-end' => $belongsToAuth])>
        {{ $replyLabel }}
    </x-wirechat::wallpaper-chip>

    {{-- The quoted text sits on a plain element: a component tag would trim its edge spaces. --}}
    <div data-wc-quote @if ($quote && ! $quotesDeleted) data-wc-quote-id="{{ $parent->id }}" data-wc-quote-offset="{{ $quote['offset'] }}" data-wc-quote-text="{{ $quote['text'] }}" @endif @class([
        'relative px-1 border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-accent)] overflow-hidden ',
        ' border-r-4 ml-auto' => $belongsToAuth,
        ' border-l-4 mr-auto ' => !$belongsToAuth,
    ])>
        @if ($quotesDeleted)
            <x-wirechat::wallpaper-chip tag="p" dusk="deleted-quote" class="max-w-fit rounded-full px-3 py-1 text-sm italic">
                {{ __('wirechat::chat.actions.delete_message.deleted_quote') }}
            </x-wirechat::wallpaper-chip>
        @elseif ($quote)
            <x-wirechat::button variant="plain" dusk="reply-quote" x-on:click="jumpToQuote($event)"
                title="{{ __('wirechat::chat.actions.quote.jump') }}"
                class="block max-w-full cursor-pointer rounded-lg bg-zinc-100 px-3 py-1.5 text-start text-sm text-zinc-900 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:bg-zinc-800 dark:text-white" icon="quote">
                <span class="line-clamp-4 whitespace-pre-wrap wrap-anywhere"><span aria-hidden="true" class="me-1 font-serif text-base leading-none text-primary-600 dark:text-primary-400">&ldquo;</span>{{ $quote['text'] }}</span>
            </x-wirechat::button>
        @elseif (isset($replyPhotos[$parent->id]))
            {{-- The gallery holds no recordings, so a quoted video message leads to its original instead. --}}
            <x-wirechat::button variant="plain" :data-wc-view="$parent->attachment->isVideoMessage() ? false : $parent->attachment->getKey()"
                :wire:click="$parent->attachment->isVideoMessage() ? 'jumpToMessage('.(int) $parent->id.')' : false"
                aria-label="{{ $parent->attachment->isVideoMessage() ? __('wirechat::media.show_original') : ($parent->attachment->isVideo() ? __('wirechat::media.open_video') : __('wirechat::media.open_photo')) }}"
                class="relative block cursor-pointer overflow-hidden rounded-lg focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">
                @if ($parent->attachment->isVideo())
                    <video dusk="reply-video-quote" width="128" height="128"
                        wire:ignore wire:key="quoted-video-{{ $message->id }}-{{ $parent->attachment->getKey() }}"
                        data-wc-media-src="{{ $replyPhotos[$parent->id] }}#t=0.1" x-bind:src="$el.dataset.wcMediaSrc"
                        muted playsinline preload="metadata" tabindex="-1" draggable="false" disablepictureinpicture disableremoteplayback
                        aria-label="{{ $parent->attachment->original_name ?: __('wirechat::chat.labels.attachment') }}"
                        class="pointer-events-none block size-32 bg-black object-cover"></video>
                    <span aria-hidden="true" class="pointer-events-none absolute inset-0 grid place-items-center">
                        <span class="grid size-10 place-items-center rounded-full bg-black/60 text-white">
                            <x-wirechat::icons.play-solid class="size-5" />
                        </span>
                    </span>
                @else
                    <img dusk="reply-photo-quote" draggable="false" loading="lazy" decoding="async" width="128" height="128"
                        class="size-32 object-cover" src="{{ $replyPhotos[$parent->id] }}"
                        alt="{{ $parent->attachment->original_name ?: __('wirechat::media.open_photo') }}">
                @endif
            </x-wirechat::button>
            {{-- The photo opens the viewer. Keep the jump distinct even without a caption. --}}
            <x-wirechat::button variant="plain" wire:click="jumpToMessage({{ (int) $parent->id }})"
                title="{{ __('wirechat::media.show_original') }}"
                aria-label="{{ __('wirechat::media.show_original') }}"
                @class([
                    'flex max-w-full cursor-pointer items-center justify-center gap-1.5 rounded-full focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500',
                    'mt-1 min-h-9 bg-zinc-100 px-3 py-1 text-start text-sm text-zinc-900 dark:bg-zinc-800 dark:text-white' => filled($parent->body),
                    'absolute end-2 bottom-1 size-9 bg-black/60 text-white hover:bg-black/80' => blank($parent->body),
                ])>
                <x-wirechat::icons.arrow-turn-back class="size-4 shrink-0 rtl:-scale-x-100" />
                @if (filled($parent->body))
                    <span class="truncate">{{ $parent->body }}</span>
                @endif
            </x-wirechat::button>
        @else
            <p class="bg-[var(--wc-light-secondary)] dark:text-white break-all dark:bg-[var(--wc-dark-secondary)] text-black line-clamp-1 text-sm rounded-full max-w-fit px-3 py-1">
                {{ $quoteText($parent) }}
            </p>
        @endif
    </div>
</div>
