<div
    x-ref="main-chat-body"
    data-wc-chat-body
    @if ($usesHistoryViewport)
        role="region" aria-label="{{ $historyLabel }}" tabindex="0"
        data-wc-history-viewport="30"
        data-wc-history-limit="{{ $historyWindowLimit ?? 0 }}"
    @endif
    data-wc-wallpaper
    @unless ($this->isWidget()) data-wc-chat-history @endunless
    x-data="wirechatHistory($el, $wire)"
    @pointerdown.capture="keepSelection($event)"
    @pointerdown="pressMessage($event)"
    @dblclick="quickReact($event)"
    @contextmenu="messageMenu($event)"
    @click.capture="afterMessagePress($event)"
    @wheel.passive="onWheel($event)"
    @scroll="onScroll()"
    @visibilitychange.document="readPosition(el)"
    @scroll-bottom.window="onScrollBottom($event)"
    @scroll-to-message.window="onScrollToMessage($event)"
    @older-loaded.window="onOlderLoaded($event)"
    x-cloak
    x-bind:style="prependResizeObserver ? { overflowAnchor: 'none' } : {}"
    x-bind:class="{'opacity-0 pointer-events-none': initializing}"
    class='flex flex-col h-full scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent transition-opacity duration-150 relative gap-1 p-4 md:p-5 lg:p-4 grow overscroll-contain overflow-x-hidden w-full my-auto
        focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-zinc-700 dark:focus-visible:outline-zinc-200'
    data-message-today="{{ __('wirechat::chat.message_groups.today') }}"
    data-message-yesterday="{{ __('wirechat::chat.message_groups.yesterday') }}"
    style="contain: layout paint"
>

    <div x-cloak wire:loading.delay.class.remove="invisible" wire:target="loadOlder" class="invisible transition-all duration-300 ">
        <x-wirechat::loading-spin />
    </div>

    @if ($usesHistoryViewport)
        {{-- When even the server window fits, there is no scroll event to request a page. --}}
        <div wire:key="history-navigation" x-cloak x-show="$data.canPageWithoutScroll" class="absolute inset-x-0 top-2 flex justify-center gap-2">
            <button type="button" data-wc-history-older x-show="$wire.canLoadOlder" @click="loadOlderWithStableScroll()"
                x-bind:disabled="loadingOlder || loadingNewer"
                class="rounded-full bg-zinc-100 px-3 py-1 text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                <x-wirechat::glyph name="up" /> {{ __('wirechat::chats.labels.load_more') }}
            </button>
            <button type="button" data-wc-history-newer x-show="$wire.canLoadNewer" @click="loadNewerIfNeeded()"
                x-bind:disabled="loadingOlder || loadingNewer"
                class="rounded-full bg-zinc-100 px-3 py-1 text-xs text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                <x-wirechat::glyph name="down" /> {{ __('wirechat::chats.labels.load_more') }}
            </button>
        </div>
    @endif

    {{-- Each spacer cancels its own flex gap. Keep both outside the conditional message loop. --}}
    <div wire:key="history-before" data-wc-history-spacer="before" aria-hidden="true" class="pointer-events-none -mt-1 shrink-0"></div>

    @if ($loadedMessages)
        @foreach ($loadedMessages as $date => $messageGroup)

            @foreach ($messageRows[$date] as [
                'key' => $key,
                'message' => $message,
                'encryptedId' => $encryptedId,
                'belongsToAuth' => $belongsToAuth,
                'parent' => $parent,
                'attachment' => $attachment,
                'isEmoji' => $isEmoji,
                'canUseConversationMessageActions' => $canUseConversationMessageActions,
                'canReplyToMessage' => $canReplyToMessage,
                'canDeleteMessageForEveryone' => $canDeleteMessageForEveryone,
                'canDeleteMessageForMe' => $canDeleteMessageForMe,
                'usesDeleteDialog' => $usesDeleteDialog,
                'quotesDeleted' => $quotesDeleted,
                'quote' => $quote,
                'canQuoteMessage' => $canQuoteMessage,
                'canForwardMessage' => $canForwardMessage,
                'canPinMessage' => $canPinMessage,
                'canUnpinMessage' => $canUnpinMessage,
                'service' => $service,
                'forwardedFrom' => $forwardedFrom,
                'canCopyMessage' => $canCopyMessage,
                'canDownloadAttachment' => $canDownloadAttachment,
                'canEditMessage' => $canEditMessage,
                'canReactToMessage' => $canReactToMessage,
                'isEditing' => $isEditing,
                'hasDropdownMessageActions' => $hasDropdownMessageActions,
                'hasMessageActions' => $hasMessageActions,
                'previousMessage' => $previousMessage,
                'nextMessage' => $nextMessage,
                'sender' => $sender,
                'receiver' => $receiver,
                'videoWidth' => $videoWidth,
                'videoHeight' => $videoHeight,
                'videoFrameOrientation' => $videoFrameOrientation,
                'reactionGroups' => $reactionGroups,
                'canSeeReactors' => $canSeeReactors,
                'canShowReadInfo' => $canShowReadInfo,
                'startsRun' => $startsRun,
                'startsUnread' => $startsUnread,
                'reuse' => $reuse,
                'revision' => $revision,
                'receipt' => $receipt,
                'album' => $album,
            ])
                @if ($reuse)
                    <template data-wc-history-reuse="{{ $message->id }}" data-wc-history-revision="{{ $revision }}"></template>
                    @continue
                @endif
                {{-- One stable separator per message lets local dates split or merge around UTC midnight during Livewire morphs. --}}
                <div
                    wire:key="date-{{ $message->id }}"
                    dusk="message-date-separator"
                    data-wirechat-local-date-separator
                    data-wirechat-local-date="{{ $message->created_at?->toIso8601String() }}"
                    @if ($this->panel()->hasMessageSearch())
                        role="button" tabindex="0" title="{{ __('wirechat::chat.search.calendar') }}"
                        x-on:click="$dispatch('wc-calendar', { date: $el.dataset.wirechatLocalDate })"
                        x-on:keydown.enter="$dispatch('wc-calendar', { date: $el.dataset.wirechatLocalDate })"
                    @endif
                    style="display: {{ $key === 0 ? 'flex' : 'none' }}"
                    class="sticky top-2 z-50 mx-auto mt-3 mb-2 flex h-6 w-24 py-3 items-center justify-center rounded-full border border-zinc-200/70 bg-white/85 px-2.5 text-center text-[11px] font-medium leading-none text-zinc-600 wc-shadow backdrop-blur dark:border-zinc-700/70 dark:bg-zinc-800/85 dark:text-zinc-300"
                >
                    {{ $date }}
                </div>
                @if ($service)
                    <div class="my-1 flex flex-wrap justify-center" data-message-id="{{ $message->id }}" id="{{ $this->wirechatElementId('message-'.$message->id) }}" wire:key="msg-{{ $message->id }}">
                        @if ($startsUnread)
                            <x-wirechat::unread-divider />
                        @endif
                        <button type="button" dusk="service-message" wire:click="jumpToPinned(@js((int) ($service['pinned'] ?? 0)))"
                            class="max-w-[85%] cursor-pointer truncate rounded-full bg-zinc-100 px-3 py-1 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            <x-wirechat::glyph name="pin" />
                            {{ $belongsToAuth ? __('wirechat::chat.pins.you_pinned') : __('wirechat::chat.pins.pinned_by', ['name' => $message->sendable?->wirechat_name ?? __('wirechat::chat.labels.user')]) }}
                        </button>
                    </div>
                    @continue
                @endif

                {{-- Messages of one sender sit close together, a new run gets air --}}
                <div
                    @class(['flex gap-2', 'mt-2.5' => $startsRun, 'flex-wrap' => $startsUnread])
                    data-message-id="{{ $message->id }}"
                    @if ($album) data-wc-album="{{ $album }}" @endif
                    @if ($revision) data-wc-history-revision="{{ $revision }}" @endif
                    @if ($hasMessageActions) data-message-token="{{ $encryptedId }}" @endif
                    id="{{ $this->wirechatElementId('message-'.$message->id) }}"
                    wire:key="msg-{{ $message->id }}"
                >

                    {{-- Inside the keyed row: the history expects only dates and messages as siblings. --}}
                    @if ($startsUnread)
                        <x-wirechat::unread-divider />
                    @endif

                    {{-- Message user Avatar --}}
                    {{-- Hide avatar if message belongs to auth --}}
                    @if (!$belongsToAuth && !$isPrivate)
                        <div @class([
                            'shrink-0 mb-auto  -mb-2',
                            // One avatar per run, next to its first message
                            'invisible' => ! $startsRun,
                        ])>
                            <x-wirechat::avatar src="{{ $message->sendable?->wirechat_avatar_url ?? null }}" class="h-8 w-8" />
                        </div>
                    @endif

                    {{-- we use w-[95%] to leave space for the image --}}
                    <div class="min-w-0 flex-1">
                        <div @class([
                            'max-w-[85%] md:max-w-[78%]  flex flex-col gap-y-2  ',
                            'ml-auto' => $belongsToAuth])>



                            @if ($forwardedFrom)
                                <p dusk="forwarded-from" @class(['max-w-full truncate px-2 text-xs text-zinc-500 dark:text-zinc-300', 'text-end' => $belongsToAuth])>
                                    {{ __('wirechat::chat.actions.forward.from') }}
                                    @if ($forwardedFrom['linked'] && $encryptedId)
                                        <button type="button" dusk="forwarded-author" wire:click="openForwardAuthor(messageToken($event))"
                                            class="cursor-pointer font-semibold text-primary-600 hover:underline dark:text-primary-400"><x-wirechat::glyph name="forward" :mirror="true" />{{ $forwardedFrom['name'] ?? __('wirechat::chat.labels.user') }}</button>
                                    @else
                                        <span class="font-semibold">{{ $forwardedFrom['name'] ?? __('wirechat::chat.labels.user') }}</span>
                                    @endif
                                </p>
                            @endif

                            {{-- Show parent/reply message --}}
                            @if ($parent != null)
                                <div @if ($hasDropdownMessageActions && ! $isEditing) data-wc-message-content @endif @class([
                                    'max-w-fit   flex flex-col gap-y-2',
                                    'ml-auto' => $belongsToAuth,
                                    // 'ml-9 sm:ml-10' => !$belongsToAuth,
                                ])>



                                    <p class="text-xs text-gray-500 dark:text-gray-300 px-2">
                                        @if ($parent?->ownedBy($this->auth) && $message?->ownedBy($this->auth))
                                            {{ __('wirechat::chat.labels.you_replied_to_yourself') }}
                                        @elseif ($parent?->ownedBy($this->auth))
                                            {{ __('wirechat::chat.labels.participant_replied_to_you', ['sender' => $sender]) }}
                                        @elseif ($message?->ownedBy($parent->sendable))
                                            {{ __('wirechat::chat.labels.participant_replied_to_themself', ['sender' => $sender]) }}
                                        @else
                                            {{ __('wirechat::chat.labels.participant_replied_other_participant', ['sender' => $sender, 'receiver' => $receiver]) }}
                                        @endif
                                    </p>



                                    <div data-wc-quote @class([
                                        'relative px-1 border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-accent)] overflow-hidden ',
                                        ' border-r-4 ml-auto' => $belongsToAuth,
                                        ' border-l-4 mr-auto ' => !$belongsToAuth,
                                    ])>
                                        @if ($quotesDeleted)
                                            <p dusk="deleted-quote" class="max-w-fit rounded-full bg-zinc-100 px-3 py-1 text-sm italic text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                                {{ __('wirechat::chat.actions.delete_message.deleted_quote') }}
                                            </p>
                                        @elseif ($quote)
                                            <button type="button" dusk="reply-quote" x-on:click="jumpToQuote($event)"
                                                data-wc-quote-id="{{ $parent->id }}" data-wc-quote-offset="{{ $quote['offset'] }}" data-wc-quote-text="{{ $quote['text'] }}"
                                                title="{{ __('wirechat::chat.actions.quote.jump') }}"
                                                class="block max-w-full cursor-pointer rounded-lg bg-zinc-100 px-3 py-1.5 text-start text-sm text-zinc-900 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:bg-zinc-800 dark:text-white">
                                                <x-wirechat::glyph name="quote" />
                                                <span class="line-clamp-4 whitespace-pre-wrap wrap-anywhere"><span aria-hidden="true" class="me-1 font-serif text-base leading-none text-primary-600 dark:text-primary-400">&ldquo;</span>{{ $quote['text'] }}</span>
                                            </button>
                                        @elseif (isset($replyPhotos[$parent->id]))
                                            <button type="button" data-wc-view="{{ $parent->attachment->getKey() }}" aria-label="{{ $parent->attachment->isVideo() ? __('wirechat::media.open_video') : __('wirechat::media.open_photo') }}"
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
                                                            <svg viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M8 5v14l11-7z" /></svg>
                                                        </span>
                                                    </span>
                                                @else
                                                    <img dusk="reply-photo-quote" draggable="false" loading="lazy" decoding="async" width="128" height="128"
                                                        class="size-32 object-cover" src="{{ $replyPhotos[$parent->id] }}"
                                                        alt="{{ $parent->attachment->original_name ?: __('wirechat::media.open_photo') }}">
                                                @endif
                                            </button>
                                            {{-- The photo opens the viewer. Keep the jump distinct even without a caption. --}}
                                            <button type="button" wire:click="jumpToMessage(@js((int) $parent->id))"
                                                title="{{ __('wirechat::media.show_original') }}"
                                                aria-label="{{ __('wirechat::media.show_original') }}"
                                                @class([
                                                    'flex max-w-full cursor-pointer items-center justify-center gap-1.5 rounded-full focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500',
                                                    'mt-1 min-h-9 bg-zinc-100 px-3 py-1 text-start text-sm text-zinc-900 dark:bg-zinc-800 dark:text-white' => filled($parent->body),
                                                    'absolute end-2 bottom-1 size-9 bg-black/60 text-white hover:bg-black/80' => blank($parent->body),
                                                ])>
                                                <svg class="size-4 shrink-0 rtl:-scale-x-100" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M10 5 4 11l6 6M4 11h10a6 6 0 0 1 6 6v2" />
                                                </svg>
                                                @if (filled($parent->body))
                                                    <span class="truncate">{{ $parent->body }}</span>
                                                @endif
                                            </button>
                                        @else
                                            <p class="bg-[var(--wc-light-secondary)] dark:text-white break-all dark:bg-[var(--wc-dark-secondary)] text-black line-clamp-1 text-sm rounded-full max-w-fit px-3 py-1">
                                                {{ $quoteText($parent) }}
                                            </p>
                                        @endif
                                    </div>


                                </div>
                            @endif



                            {{-- Body section --}}
                            <div data-wc-row-body @class([
                                'flex gap-1 md:gap-4 group transition-transform ',
                                'justify-end' => $belongsToAuth,
                            ])>

                                {{-- Message Actions --}}
                                @if ($hasMessageActions)
                                <div dusk="message_actions" @class(['wc-message-actions my-auto flex shrink-0 items-center gap-1', 'order-1' => !$belongsToAuth])>
                                    {{-- reply button --}}
                                    @if ($canReplyToMessage)
                                    <button type="button" dusk="reply_to_message_icon" data-wc-reply wire:click="setReply(messageToken($event))"
                                        aria-label="{{ __('wirechat::chat.actions.reply.label') }}"
                                        class="wc-message-action">

                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                            fill="currentColor" class="bi bi-reply-fill w-4 h-4 dark:text-white"
                                            viewBox="0 0 16 16">
                                            <path
                                                d="M5.921 11.9 1.353 8.62a.72.72 0 0 1 0-1.238L5.921 4.1A.716.716 0 0 1 7 4.719V6c1.5 0 6 0 7 8-2.5-4.5-7-4-7-4v1.281c0 .56-.606.898-1.079.62z" />
                                        </svg>
                                    </button>
                                    @endif
                                    @if ($hasDropdownMessageActions)
                                    {{-- Dropdown actions button --}}
                                    <x-wirechat::dropdown data-wc-message-menu class="{{ $canReactToMessage ? 'min-w-56' : 'min-w-40' }}" align="{{ $belongsToAuth ? 'right' : 'left' }}"
                                        width="48">
                                        <x-slot name="trigger">
                                            {{-- Dots --}}
                                            <button type="button" dusk="message_actions_dropdown" aria-haspopup="true" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                                                aria-label="{{ __('wirechat::chat.labels.message_actions') }}"
                                                class="wc-message-action">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                    fill="currentColor"
                                                    class="bi bi-three-dots h-3 w-3 text-gray-700 dark:text-white"
                                                    viewBox="0 0 16 16">
                                                    <path
                                                        d="M3 9.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3m5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3m5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3" />
                                                </svg>
                                            </button>
                                        </x-slot>
                                        <x-slot name="content">

                                            @if ($canReactToMessage)
                                                <fieldset dusk="message_reaction_picker" aria-label="{{ __('wirechat::chat.accessibility.emoji') }}"
                                                    wire:loading.attr="disabled" wire:target="reactToMessage"
                                                    @class(['wc-reaction-picker grid min-w-0 border-b border-zinc-200 pb-1 dark:border-zinc-700', 'grid-cols-7' => $hasMoreReactions, 'grid-cols-6' => ! $hasMoreReactions])>
                                                    @foreach ($reactionOptions as ['emoji' => $emoji, 'label' => $reactionLabel])
                                                        <button type="button" wire:click="reactToMessage(messageToken($event), @js($emoji))"
                                                            aria-label="{{ $reactionLabel }}">{{ $emoji }}</button>
                                                    @endforeach
                                                    @if ($hasMoreReactions)
                                                        <button type="button" dusk="more_reactions" x-on:click="moreReactions($event)"
                                                            aria-label="{{ __('wirechat::chat.reactions.more') }}" title="{{ __('wirechat::chat.reactions.more') }}" class="text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="plus" class="me-0!" /></button>
                                                    @endif
                                                </fieldset>
                                            @endif

                                            @if ($canSeeReactors)
                                                <x-wirechat::dropdown-item dusk="reactors_button" x-on:click="showReactors($event)">
                                                    <x-wirechat::glyph name="smile" />
                                                    @lang('wirechat::chat.reactions.title')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canCopyMessage)
                                                <x-wirechat::actions.copy
                                                    x-on:click="open = false"
                                                    :value="$message->body"
                                                    :success-message="__('wirechat::chat.actions.copy_message.success_message')"
                                                    :prompt-message="__('wirechat::chat.actions.copy_message.prompt')">
                                                    <x-wirechat::dropdown-item dusk="copy_message_button">
                                                        <x-wirechat::glyph name="copy" />
                                                        @lang('wirechat::chat.actions.copy_message.label')
                                                    </x-wirechat::dropdown-item>
                                                </x-wirechat::actions.copy>
                                            @endif

                                            @if ($attachment && ! $hidesAttachments && ($attachment->isVideoMessage() || (! $attachment->isVoiceMessage() && ($attachment->isImage() || $attachment->isVideo()))))
                                                <x-wirechat::dropdown-item dusk="open_attachment_button"
                                                    :data-wc-view="$attachment->isVideoMessage() ? false : $attachment->getKey()"
                                                    :data-wc-view-src="$attachment->isVideoMessage() ? $attachment->url : false">
                                                    <x-wirechat::glyph name="open" />
                                                    @lang('wirechat::media.open')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canDownloadAttachment)
                                                <x-wirechat::dropdown-item dusk="download_attachment_button" wire:click="downloadMessageAttachment(messageToken($event))">
                                                    <x-wirechat::glyph name="download" />
                                                    @lang('wirechat::chat.actions.download_attachment.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canEditMessage)
                                                <x-wirechat::dropdown-item dusk="edit_message_button" wire:click="startEditingMessage(messageToken($event))">
                                                    <x-wirechat::glyph name="edit" />
                                                    @lang('wirechat::chat.actions.edit_message.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($usesDeleteDialog && ($canDeleteMessageForEveryone || $canDeleteMessageForMe))
                                                <x-wirechat::dropdown-item dusk="delete_message" x-on:click="askToDelete($event)" :data-wc-delete-everyone="$canDeleteMessageForEveryone ? '1' : '0'">
                                                    <x-wirechat::glyph name="trash" />
                                                    @lang('wirechat::chat.actions.delete_message.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canDeleteMessageForEveryone && ! $usesDeleteDialog)
                                                <x-wirechat::dropdown-item dusk="delete_message_for_everyone" wire:click="deleteForEveryone(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_everyone.confirmation_message') }}">
                                                    <x-wirechat::glyph name="trash" />
                                                    @lang('wirechat::chat.actions.delete_for_everyone.label')
                                                </x-wirechat::dropdown-item>
                                            @endif


                                            {{-- Dont show delete for me if is group --}}
                                            @if ($canDeleteMessageForMe && ! $usesDeleteDialog)
                                            <x-wirechat::dropdown-item dusk="delete_message_for_me" wire:click="deleteForMe(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_me.confirmation_message') }}">
                                                <x-wirechat::glyph name="trash" />
                                                @lang('wirechat::chat.actions.delete_for_me.label')
                                            </x-wirechat::dropdown-item>
                                            @endif


                                            @if ($canPinMessage)
                                                <x-wirechat::dropdown-item dusk="pin_message_button" x-on:click="pinMessage($event)">
                                                    <x-wirechat::glyph name="pin" />
                                                    @lang('wirechat::chat.pins.pin')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canUnpinMessage)
                                                <x-wirechat::dropdown-item dusk="unpin_message_button" wire:click="unpinMessage(messageToken($event))">
                                                    <x-wirechat::glyph name="unpin" />
                                                    @lang('wirechat::chat.pins.unpin')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canForwardMessage)
                                                <x-wirechat::dropdown-item dusk="forward_message_button" x-on:click="forwardMessage($event)">
                                                    <x-wirechat::glyph name="forward" :mirror="true" />
                                                    @lang('wirechat::chat.actions.forward.label')
                                                </x-wirechat::dropdown-item>

                                                <x-wirechat::dropdown-item dusk="select_message_button" x-on:click="selectMessage($event)">
                                                    <x-wirechat::glyph name="select" />
                                                    @lang('wirechat::chat.actions.forward.select')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canQuoteMessage)
                                                <x-wirechat::dropdown-item dusk="quote_message_button" x-on:click="quoteMessage($event)">
                                                    <x-wirechat::glyph name="quote" />
                                                    @lang('wirechat::chat.actions.quote.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canReplyToMessage)
                                            <x-wirechat::dropdown-item dusk="reply_to_message_button" wire:click="setReply(messageToken($event))">
                                                <x-wirechat::glyph name="reply" :mirror="true" />
                                                @lang('wirechat::chat.actions.reply.label')
                                            </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canShowReadInfo)
                                                @include('wirechat::livewire.chat.partials.read-info')
                                            @endif


                                        </x-slot>
                                    </x-wirechat::dropdown>
                                    @endif

                                </div>
                                @endif


                                {{-- Message body --}}
                                <div @if ($hasDropdownMessageActions && ! $isEditing) data-wc-message-content @endif class="relative flex min-w-0 max-w-[95%] flex-col gap-2">
                                    {{-- Show sender name for group messages. --}}


                                    {{-- -------------------- --}}
                                    {{-- Attachment section --}}
                                    {{-- -------------------- --}}
                                    @if ($attachment)
                                        @if (!$belongsToAuth && $isGroup)
                                            <div dusk="message-sender-name" @class([
                                                'max-w-60 truncate shrink-0 text-xs font-semibold leading-tight text-[var(--primary-600)] dark:text-[var(--primary-300)]',
                                                // Hide sender name if the previous message is from the same user
                                                'hidden' => ! $startsRun,
                                            ])>
                                                {{ $message->user?->wirechat_name ?? __('wirechat::chat.labels.user') }}
                                            </div>
                                        @endif

                                        <x-wirechat::attachment-bubble
                                            :previous-message="$previousMessage"
                                            :message="$message"
                                            :next-message="$nextMessage"
                                            :belongs-to-auth="$belongsToAuth"
                                            :has-solid-color-tone="$hasSolidColorTone"
                                            :receipt="$receipt"
                                            :bare="! $hidesAttachments && $attachment->isVideoMessage()"
                                            :conversation-id="$conversation->getKey()"
                                        >
                                            @if ($hidesAttachments)
                                                <p dusk="message-attachment-hidden" class="max-w-xs px-3 py-2 text-sm italic text-zinc-600 dark:text-zinc-400">
                                                    {{ __('wirechat::chat.message_request.labels.attachment_hidden') }}
                                                </p>
                                            {{-- Recorded in the chat. Asked first: recorded audio can look like a video file. --}}
                                            @elseif ($attachment->isVoiceMessage() || $attachment->isVideoMessage())
                                                <x-wirechat::recording-player :attachment="$attachment" :incoming="! $belongsToAuth" :solid="$belongsToAuth && $hasSolidColorTone"
                                                    :media-width="$videoWidth > 0 ? $videoWidth : null"
                                                    :media-height="$videoHeight > 0 ? $videoHeight : null" />
                                            @elseif ($attachment->isAudio())
                                                <x-wirechat::audio-player :src="$attachment->url" :name="$attachment->original_name" :duration="$attachment->durationSeconds()" dusk="audio-attachment" @class(['wc-audio-solid' => $belongsToAuth && $hasSolidColorTone]) />
                                            {{-- Attachment is video --}}
                                            @elseif ($attachment->isVideo())
                                                <x-wirechat::video
                                                    source="{{ $attachment?->url }}"
                                                    :media-width="$videoWidth > 0 ? $videoWidth : null"
                                                    :media-height="$videoHeight > 0 ? $videoHeight : null"
                                                    :frame-orientation="$videoFrameOrientation"
                                                    :view-id="$attachment->getKey()"
                                                    :duration="$attachment->durationSeconds()"
                                                />

                                            @elseif($attachment->isImage())
                                                @include('wirechat::livewire.chat.partials.image', [ 'previousMessage' => $previousMessage, 'message' => $message, 'nextMessage' => $nextMessage, 'belongsToAuth' => $belongsToAuth, 'attachment' => $attachment ])
                                            @else
                                                {{-- Attachment is file --}}
                                                @include('wirechat::livewire.chat.partials.file', [ 'attachment' => $attachment, 'belongsToAuth' => $belongsToAuth, 'hasSolidColorTone' => $hasSolidColorTone ])
                                            @endif
                                        </x-wirechat::attachment-bubble>

                                    @endif

                                    {{-- if message is emoji then don't show the styled messagebody layout --}}
                                    @if ($isEditing)
                                        <form wire:submit="updateMessage" wire:key="edit-{{ $message->id }}" dusk="edit_message_form"
                                            class="wc-shadow flex w-64 max-w-full flex-col gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-2 sm:w-96 dark:border-zinc-700 dark:bg-zinc-800">
                                            @if ($isGroup)
                                                @include('wirechat::livewire.chat.partials.mention-list', ['field' => 'editMentionIds', 'class' => 'relative'])
                                            @endif
                                            <textarea wire:model="editBody" rows="3" data-wc-mention-input maxlength="{{ $this->panel()->getMaxMessageLength() }}"
                                                aria-label="{{ __('wirechat::chat.actions.edit_message.heading') }}"
                                                @if ($errors->has('editBody')) aria-invalid="true" aria-describedby="wc-edit-error-{{ $this->getId() }}" @endif
                                                x-data="wirechatEditor(@js($focusMessageEditor ?? true))"
                                                x-on:keydown.enter="saveOnEnter($event)"
                                                x-on:keydown.escape.stop.prevent="$wire.cancelEditingMessage()"
                                                class="wc-gradient-surface w-full resize-none rounded-lg border border-zinc-200 bg-white text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></textarea>
                                            @error('editBody')
                                                <p id="wc-edit-error-{{ $this->getId() }}" role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                            @enderror
                                            <div class="flex justify-end gap-2 text-sm">
                                                <button type="button" wire:click="cancelEditingMessage" class="rounded-md px-3 py-1 text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-700">
                                                    <x-wirechat::glyph name="x" />
                                                    @lang('wirechat::chat.actions.edit_message.cancel')
                                                </button>
                                                <button type="submit" class="wc-gradient rounded-md bg-primary-600 px-3 py-1 font-medium text-white hover:bg-primary-700">
                                                    <x-wirechat::glyph name="check" />
                                                    @lang('wirechat::chat.actions.edit_message.save')
                                                </button>
                                            </div>
                                        </form>
                                    @elseif ($isEmoji)
                                        <p class="text-5xl dark:text-white ">
                                            {{ $message->body }}
                                        </p>
                                    @endif

                                    {{-- -------------------- --}}
                                    {{-- Message body section --}}
                                    {{-- If message is not emoji then show the message body styles --}}
                                    {{-- -------------------- --}}

                                    @if ($message->body && !$isEmoji && !$isEditing)
                                    @include('wirechat::livewire.chat.partials.message', [ 'previousMessage' => $previousMessage, 'message' => $message, 'nextMessage' => $nextMessage, 'belongsToAuth' => $belongsToAuth, 'isGroup' => $isGroup, 'attachment' => $attachment])
                                    @endif

                                    {{-- A text bubble says it beside its time. --}}
                                    @if ($message->isEdited() && ($isEmoji || ! $message->body))
                                        <span dusk="message_edited" @class(['text-[11px] text-zinc-500 dark:text-zinc-400', 'ml-auto' => $belongsToAuth])>
                                            {{ __('wirechat::chat.labels.edited') }}
                                        </span>
                                    @endif

                                    @if ($hasReactions && $message->reactions->isNotEmpty())
                                        <fieldset dusk="message_reactions" wire:key="reactions-{{ $message->id }}"
                                            aria-label="{{ __('wirechat::chat.accessibility.emoji') }}"
                                            wire:loading.attr="disabled" wire:target="reactToMessage"
                                            @class(['flex min-w-0 flex-wrap gap-1', 'justify-end' => $belongsToAuth])>
                                            @foreach ($reactionGroups as ['emoji' => $emoji, 'reactions' => $reactions, 'reactedByAuth' => $reactedByAuth, 'reactorNames' => $reactorNames])
                                                <button type="button" wire:key="reaction-{{ $message->id }}-{{ $emoji }}" data-wc-reaction="{{ $emoji }}"
                                                    @if ($canReactToMessage && in_array($emoji, $reactionEmojis, true))
                                                        wire:click="reactToMessage(messageToken($event), @js($emoji))"
                                                    @else
                                                        disabled
                                                    @endif
                                                    title="{{ $reactorNames }}"
                                                    aria-label="{{ $emoji }} {{ $reactions->count() }} {{ $reactorNames }}"
                                                    aria-pressed="{{ $reactedByAuth ? 'true' : 'false' }}"
                                                    @class([
                                                        'wc-shadow inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-sm',
                                                        'border-primary-500 bg-primary-50 dark:bg-primary-950' => $reactedByAuth,
                                                        'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800' => ! $reactedByAuth,
                                                    ])>
                                                    <span>{{ $emoji }}</span>
                                                    <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ $reactions->count() }}</span>
                                                </button>
                                            @endforeach
                                        </fieldset>
                                    @endif

                                </div>

                                {{-- A lone emoji has no bubble to hold its status. --}}
                                @if ($receipt && $isEmoji && ! $attachment)
                                    <x-wirechat::receipt :state="$receipt" :conversation="$conversation->getKey()" :sent="$message->created_at" class="order-2 self-end" />
                                @endif
                            </div>
                        </div>
                    </div>

                </div>
            @endforeach
        @endforeach


    @endif

    <div wire:key="history-after" data-wc-history-spacer="after" aria-hidden="true" class="pointer-events-none -mt-1 shrink-0"></div>
    {{-- Cancel the flex gap and the marker's height to preserve the scroll range. --}}
    <div wire:key="history-tail" data-wc-history-tail aria-hidden="true" class="pointer-events-none -mt-1 -mb-px h-px shrink-0"></div>
</div>
