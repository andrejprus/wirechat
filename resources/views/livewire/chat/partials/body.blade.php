<div
    x-ref="main-chat-body"
    data-wc-chat-body
    @if ($usesHistoryViewport)
        role="region" aria-label="{{ $historyLabel }}" tabindex="0"
        data-wc-history-viewport="30"
        data-wc-history-limit="{{ $historyWindowLimit ?? 0 }}"
    @else
        data-wc-history-visits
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
    @touchstart.passive="onTouchStart($event)"
    @touchend.passive="onTouchEnd($event)"
    @keydown="onPageKey($event)"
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
        <div class="flex h-7 items-center"><x-wirechat::skeleton shape="line" :count="1" /></div>
    </div>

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
                'canSelectMessage' => $canSelectMessage,
                'canPinMessage' => $canPinMessage,
                'canUnpinMessage' => $canUnpinMessage,
                'canMarkImportant' => $canMarkImportant,
                'isImportant' => $isImportant,
                'needsReply' => $needsReply,
                'canAskForReply' => $canAskForReply,
                'canRemoveReplyMark' => $canRemoveReplyMark,
                'service' => $service,
                'forwardedFrom' => $forwardedFrom,
                'canCopyMessage' => $canCopyMessage,
                'canDownloadAttachment' => $canDownloadAttachment,
                'canEditMessage' => $canEditMessage,
                'canReactToMessage' => $canReactToMessage,
                'hasDropdownMessageActions' => $hasDropdownMessageActions,
                'hasSingleMessageAction' => $hasSingleMessageAction,
                'opensAttachment' => $opensAttachment,
                'hasMessageActions' => $hasMessageActions,
                'previousMessage' => $previousMessage,
                'nextMessage' => $nextMessage,
                'sender' => $sender,
                'receiver' => $receiver,
                'replyLabel' => $replyLabel,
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
                    @if ($searchesMessages)
                        role="button" tabindex="0" title="{{ __('wirechat::chat.search.calendar') }}"
                        x-on:click="$dispatch('wc-calendar', { date: $el.dataset.wirechatLocalDate })"
                        x-on:keydown.enter="$dispatch('wc-calendar', { date: $el.dataset.wirechatLocalDate })"
                    @endif
                    style="display: {{ $key === 0 ? 'flex' : 'none' }}"
                    class="wc-chip sticky top-2 z-50 mx-auto mt-3 mb-2 flex h-6 w-24 py-3 items-center justify-center rounded-full px-2.5 text-center text-[11px] font-medium leading-none"
                >
                    {{ $date }}
                </div>
                @if ($service)
                    <div class="my-1 flex flex-wrap justify-center" data-message-id="{{ $message->id }}" id="{{ $this->wirechatElementId('message-'.$message->id) }}" wire:key="msg-{{ $message->id }}">
                        @if ($startsUnread)
                            <x-wirechat::unread-divider />
                        @endif
                        @if (isset($service['text']))
                            <p dusk="membership-message" class="wc-chip max-w-[85%] rounded-full px-3 py-1 text-center text-xs wrap-anywhere" dir="auto">{{ $service['text'] }}</p>
                        @else
                            <x-wirechat::button variant="plain" dusk="service-message" wire:click="jumpToPinned({{ (int) ($service['pinned'] ?? 0) }})"
                                class="wc-chip max-w-[85%] cursor-pointer truncate rounded-full px-3 py-1 text-xs" icon="pin">
                                {{ $belongsToAuth ? __('wirechat::chat.pins.you_pinned') : __('wirechat::chat.pins.pinned_by', ['name' => $message->sendable?->wirechat_name ?? __('wirechat::chat.labels.user')]) }}
                            </x-wirechat::button>
                        @endif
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
                    @if ($canForwardMessage) data-wc-may-forward @endif
                    @if ($canDeleteMessageForMe) data-wc-may-delete-mine @endif
                    @if ($canDeleteMessageForEveryone) data-wc-may-delete-all @endif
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
                                <x-wirechat::wallpaper-chip tag="p" dusk="forwarded-from" @class(['w-fit max-w-full truncate rounded-full px-2.5 py-0.5 text-xs', 'self-end' => $belongsToAuth, 'self-start' => ! $belongsToAuth])>
                                    {{ __('wirechat::chat.actions.forward.from') }}
                                    @if ($forwardedFrom['linked'] && $encryptedId)
                                        <x-wirechat::button variant="plain" dusk="forwarded-author" wire:click="openForwardAuthor(messageToken($event))"
                                            class="cursor-pointer font-semibold text-primary-600 hover:underline dark:text-primary-400" icon="forward" :icon-mirror="true">{{ $forwardedFrom['name'] ?? __('wirechat::chat.labels.user') }}</x-wirechat::button>
                                    @else
                                        <span class="font-semibold">{{ $forwardedFrom['name'] ?? __('wirechat::chat.labels.user') }}</span>
                                    @endif
                                </x-wirechat::wallpaper-chip>
                            @endif

                            {{-- Show parent/reply message --}}
                            @if ($parent != null)
                                @include('wirechat::livewire.chat.partials.reply')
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
                                    <x-wirechat::button variant="plain" dusk="reply_to_message_icon" data-wc-reply wire:click="setReply(messageToken($event))"
                                        aria-label="{{ __('wirechat::chat.actions.reply.label') }}"
                                        class="wc-message-action">

                                        <x-wirechat::icons.reply-fill class="bi bi-reply-fill w-4 h-4 dark:text-white" />
                                    </x-wirechat::button>
                                    @endif
                                    @if ($hasDropdownMessageActions)
                                    {{-- Dropdown actions button --}}
                                    @if ($hasSingleMessageAction)
                                    <span x-data="wirechatDropdown" class="wc-single-action" data-wc-message-menu>
                                        @include('wirechat::livewire.chat.partials.message-actions')
                                    </span>
                                    @else
                                    <x-wirechat::dropdown data-wc-message-menu class="{{ $canReactToMessage ? 'min-w-56' : 'min-w-40' }}" align="{{ $belongsToAuth ? 'right' : 'left' }}"
                                        width="48">
                                        <x-slot name="trigger">
                                            {{-- Dots --}}
                                            <x-wirechat::button variant="plain" dusk="message_actions_dropdown" aria-haspopup="true" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                                                aria-label="{{ __('wirechat::chat.labels.message_actions') }}"
                                                class="wc-message-action">
                                                <x-wirechat::icons.three-dots class="bi bi-three-dots h-3 w-3 text-gray-700 dark:text-white" />
                                            </x-wirechat::button>
                                        </x-slot>
                                        <x-slot name="content">
                                            @include('wirechat::livewire.chat.partials.message-actions')
                                        </x-slot>
                                    </x-wirechat::dropdown>
                                    @endif
                                    @endif

                                </div>
                                @endif


                                {{-- Message body --}}
                                <div @if ($hasDropdownMessageActions) data-wc-message-content @endif class="relative flex min-w-0 max-w-[95%] flex-col gap-2">
                                    @if ($isImportant)
                                        {{-- On the outer corner of the bubble, out of the flow so that albums stay paired. --}}
                                        <span role="img" aria-label="{{ __('wirechat::chat.important.badge') }}" title="{{ __('wirechat::chat.important.badge') }}" dusk="important-mark"
                                            @class(['wc-chip absolute -top-1.5 z-10 flex size-4.5 items-center justify-center rounded-full', '-start-1.5' => $belongsToAuth, '-end-1.5' => ! $belongsToAuth])>
                                            <x-wirechat::glyph name="star" :bare="true" class="size-3 fill-current text-amber-600 dark:text-amber-400" />
                                        </span>
                                    @endif

                                    {{-- Show sender name for group messages. --}}


                                    {{-- -------------------- --}}
                                    {{-- Attachment section --}}
                                    {{-- -------------------- --}}
                                    @if ($attachment)
                                        @if (!$belongsToAuth && $isGroup)
                                            <x-wirechat::wallpaper-chip tag="div" dusk="message-sender-name" @class([
                                                'w-fit max-w-60 truncate shrink-0 self-start rounded-full px-2.5 py-0.5 text-xs font-semibold leading-tight text-[var(--primary-600)] dark:text-[var(--primary-300)]',
                                                // Hide sender name if the previous message is from the same user
                                                'hidden' => ! $startsRun,
                                            ])>
                                                {{ $message->user?->wirechat_name ?? __('wirechat::chat.labels.user') }}
                                            </x-wirechat::wallpaper-chip>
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
                                    @if ($isEmoji)
                                        <p class="text-5xl dark:text-white ">
                                            {{ $message->body }}
                                        </p>
                                    @endif

                                    {{-- -------------------- --}}
                                    {{-- Message body section --}}
                                    {{-- If message is not emoji then show the message body styles --}}
                                    {{-- -------------------- --}}

                                    @if ($message->body && !$isEmoji)
                                    @include('wirechat::livewire.chat.partials.message', [ 'previousMessage' => $previousMessage, 'message' => $message, 'nextMessage' => $nextMessage, 'belongsToAuth' => $belongsToAuth, 'isGroup' => $isGroup, 'attachment' => $attachment])
                                    @endif

                                    {{-- A text bubble says it beside its time. --}}
                                    @if ($message->isEdited() && ($isEmoji || ! $message->body))
                                        <x-wirechat::wallpaper-chip dusk="message_edited" @class(['w-fit rounded-full px-2 py-0.5 text-[11px]', 'self-end' => $belongsToAuth, 'self-start' => ! $belongsToAuth])>
                                            {{ __('wirechat::chat.labels.edited') }}
                                        </x-wirechat::wallpaper-chip>
                                    @endif

                                    @if ($needsReply)
                                        <x-wirechat::wallpaper-chip tag="p" dusk="needs-reply" @class(['flex w-fit items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium text-primary-700 dark:text-primary-300', 'self-end' => $belongsToAuth, 'self-start' => ! $belongsToAuth])>
                                            <x-wirechat::glyph name="chat" :bare="true" class="size-3 shrink-0" />
                                            {{ __('wirechat::chats.reply_marks.badge') }}
                                        </x-wirechat::wallpaper-chip>
                                    @endif

                                    @if ($hasReactions && $message->reactions->isNotEmpty())
                                        @include('wirechat::livewire.chat.partials.reactions')
                                    @endif

                                </div>

                                {{-- A lone emoji has no bubble to hold its status. --}}
                                @if ($receipt && $isEmoji && ! $attachment)
                                    <x-wirechat::wallpaper-chip class="order-2 flex shrink-0 self-end rounded-full p-1">
                                        <x-wirechat::receipt :state="$receipt" :conversation="$conversation->getKey()" :sent="$message->created_at" />
                                    </x-wirechat::wallpaper-chip>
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
