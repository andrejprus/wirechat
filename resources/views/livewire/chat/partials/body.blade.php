<main
    x-ref="main-chat-body"
    @unless ($this->isWidget()) data-wc-chat-history @endunless
    x-data="wirechatHistory($el, $wire)"
    @scroll="onScroll()"
    @visibilitychange.document="readPosition(el)"
    @scroll-bottom.window="onScrollBottom($event)"
    @scroll-to-message.window="onScrollToMessage($event)"
    @older-loaded.window="onOlderLoaded($event)"
    x-cloak
    x-bind:style="prependResizeObserver ? { overflowAnchor: 'none' } : {}"
    x-bind:class="{'opacity-0 pointer-events-none': initializing}"
     class='flex flex-col h-full scrollbar-thumb-zinc-400/70 dark:scrollbar-thumb-zinc-700 scrollbar-track-transparent transition-opacity duration-150 relative gap-1 p-4 md:p-5 lg:p-4 grow overscroll-contain overflow-x-hidden w-full my-auto'
    data-message-today="{{ __('wirechat::chat.message_groups.today') }}"
    data-message-yesterday="{{ __('wirechat::chat.message_groups.yesterday') }}"
    style="contain: layout paint"
>

    <div x-cloak wire:loading.delay.class.remove="invisible" wire:target="loadOlder" class="invisible transition-all duration-300 ">
        <x-wirechat::loading-spin />
    </div>

    {{-- Define previous message outside the loop --}}

    <!--Message-->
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
                'startsRun' => $startsRun,
            ])
                {{-- One stable separator per message lets local dates split or merge around UTC midnight during Livewire morphs. --}}
                <div
                    wire:key="date-{{ $message->id }}"
                    dusk="message-date-separator"
                    data-wirechat-local-date-separator
                    data-wirechat-local-date="{{ $message->created_at?->toIso8601String() }}"
                    style="display: {{ $key === 0 ? 'flex' : 'none' }}"
                    class="sticky top-2 z-50 mx-auto mt-3 mb-2 flex h-6 w-24 py-3 items-center justify-center rounded-full border border-zinc-200/70 bg-white/85 px-2.5 text-center text-[11px] font-medium leading-none text-zinc-600 shadow-xs backdrop-blur dark:border-zinc-700/70 dark:bg-zinc-800/85 dark:text-zinc-300"
                >
                    {{ $date }}
                </div>
                {{-- Messages of one sender sit close together, a new run gets air --}}
                <div
                    @class(['flex gap-2', 'mt-2.5' => $startsRun])
                    data-message-id="{{ $message->id }}"
                    @if ($hasMessageActions) data-message-token="{{ $encryptedId }}" @endif
                    id="{{ $this->wirechatElementId('message-'.$message->id) }}"
                    wire:key="msg-{{ $message->id }}"
                >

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



                            {{-- Show parent/reply message --}}
                            @if ($parent != null)
                                <div @class([
                                    'max-w-fit   flex flex-col gap-y-2',
                                    'ml-auto' => $belongsToAuth,
                                    // 'ml-9 sm:ml-10' => !$belongsToAuth,
                                ])>



                                    <h6 class="text-xs text-gray-500 dark:text-gray-300 px-2">
                                        @if ($parent?->ownedBy($this->auth) && $message?->ownedBy($this->auth))
                                            {{ __('wirechat::chat.labels.you_replied_to_yourself') }}
                                        @elseif ($parent?->ownedBy($this->auth))
                                            {{ __('wirechat::chat.labels.participant_replied_to_you', ['sender' => $sender]) }}
                                        @elseif ($message?->ownedBy($parent->sendable))
                                            {{ __('wirechat::chat.labels.participant_replied_to_themself', ['sender' => $sender]) }}
                                        @else
                                            {{ __('wirechat::chat.labels.participant_replied_other_participant', ['sender' => $sender, 'receiver' => $receiver]) }}
                                        @endif
                                    </h6>



                                    <div @class([
                                        'px-1 border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-accent)] overflow-hidden ',
                                        ' border-r-4 ml-auto' => $belongsToAuth,
                                        ' border-l-4 mr-auto ' => !$belongsToAuth,
                                    ])>
                                        <p
                                            class=" bg-[var(--wc-light-secondary)] dark:text-white break-all  dark:bg-[var(--wc-dark-secondary)] text-black line-clamp-1 text-sm  rounded-full max-w-fit   px-3 py-1 ">
                                            {{ $parent?->body != '' ? $parent?->body : ($parent->attachment ? __('wirechat::chat.labels.attachment') : '') }}
                                        </p>
                                    </div>


                                </div>
                            @endif



                            {{-- Body section --}}
                            <div @class([
                                'flex gap-1 md:gap-4 group transition-transform ',
                                'justify-end' => $belongsToAuth,
                            ])>

                                {{-- Message Actions --}}
                                @if ($hasMessageActions)
                                <div dusk="message_actions" @class([ 'my-auto flex  w-auto  items-center gap-2', 'order-1' => !$belongsToAuth, ])>
                                    {{-- reply button --}}
                                    @if ($canReplyToMessage)
                                    <button type="button" dusk="reply_to_message_icon" wire:click="setReply(messageToken($event))"
                                        aria-label="{{ __('wirechat::chat.actions.reply.label') }}"
                                        class="opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 [@media(hover:none)]:opacity-100 hover:scale-110 transition">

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
                                    <x-wirechat::dropdown class="{{ $canReactToMessage ? 'min-w-56' : 'min-w-40' }}" align="{{ $belongsToAuth ? 'right' : 'left' }}"
                                        width="48">
                                        <x-slot name="trigger">
                                            {{-- Dots --}}
                                            <button type="button" dusk="message_actions_dropdown" aria-haspopup="true" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                                                aria-label="{{ __('wirechat::chat.labels.message_actions') }}"
                                                class="opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 [@media(hover:none)]:opacity-100 p-1 hover:scale-110 transition">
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
                                                <div dusk="message_reaction_picker" class="grid grid-cols-6 border-b border-zinc-200 pb-1 dark:border-zinc-700">
                                                    @foreach ($reactionEmojis as $emoji)
                                                        <button type="button" wire:click="reactToMessage(messageToken($event), @js($emoji))" wire:loading.attr="disabled" wire:target="reactToMessage"
                                                            aria-label="{{ __('wirechat::chat.actions.react.label', ['emoji' => $emoji]) }}"
                                                            class="rounded-md p-1 text-lg leading-none hover:bg-zinc-100 dark:hover:bg-zinc-800">{{ $emoji }}</button>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if ($canCopyMessage)
                                                <x-wirechat::actions.copy
                                                    x-on:click="open = false"
                                                    :value="$message->body"
                                                    :success-message="__('wirechat::chat.actions.copy_message.success_message')"
                                                    :prompt-message="__('wirechat::chat.actions.copy_message.prompt')">
                                                    <x-wirechat::dropdown-item dusk="copy_message_button">
                                                        @lang('wirechat::chat.actions.copy_message.label')
                                                    </x-wirechat::dropdown-item>
                                                </x-wirechat::actions.copy>
                                            @endif

                                            @if ($canDownloadAttachment)
                                                <x-wirechat::dropdown-item dusk="download_attachment_button" wire:click="downloadMessageAttachment(messageToken($event))">
                                                    @lang('wirechat::chat.actions.download_attachment.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canEditMessage)
                                                <x-wirechat::dropdown-item dusk="edit_message_button" wire:click="startEditingMessage(messageToken($event))">
                                                    @lang('wirechat::chat.actions.edit_message.label')
                                                </x-wirechat::dropdown-item>
                                            @endif

                                            @if ($canDeleteMessageForEveryone)
                                                <x-wirechat::dropdown-item dusk="delete_message_for_everyone" wire:click="deleteForEveryone(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_everyone.confirmation_message') }}">
                                                    @lang('wirechat::chat.actions.delete_for_everyone.label')
                                                </x-wirechat::dropdown-item>
                                            @endif


                                            {{-- Dont show delete for me if is group --}}
                                            @if ($canDeleteMessageForMe)
                                            <x-wirechat::dropdown-item dusk="delete_message_for_me" wire:click="deleteForMe(messageToken($event))" wire:confirm="{{ __('wirechat::chat.actions.delete_for_me.confirmation_message') }}">
                                                @lang('wirechat::chat.actions.delete_for_me.label')
                                            </x-wirechat::dropdown-item>
                                            @endif


                                            @if ($canReplyToMessage)
                                            <x-wirechat::dropdown-item dusk="reply_to_message_button" wire:click="setReply(messageToken($event))">
                                                @lang('wirechat::chat.actions.reply.label')
                                            </x-wirechat::dropdown-item>
                                            @endif


                                        </x-slot>
                                    </x-wirechat::dropdown>
                                    @endif

                                </div>
                                @endif


                                {{-- Message body --}}
                                <div class="flex flex-col gap-2 max-w-[95%] relative">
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
                                            :has-solid-color-tone="$this->panel()->hasSolidColorTone()"
                                        >
                                            @if ($hidesAttachments)
                                                <p dusk="message-attachment-hidden" class="max-w-xs px-3 py-2 text-sm italic text-zinc-600 dark:text-zinc-400">
                                                    {{ __('wirechat::chat.message_request.labels.attachment_hidden') }}
                                                </p>
                                            {{-- Attachment is video --}}
                                            @elseif ($attachment->isVideo())
                                                <x-wirechat::video
                                                    source="{{ $attachment?->url }}"
                                                    :media-width="$videoWidth > 0 ? $videoWidth : null"
                                                    :media-height="$videoHeight > 0 ? $videoHeight : null"
                                                    :frame-orientation="$videoFrameOrientation"
                                                />

                                            @elseif($attachment->isImage())
                                                @include('wirechat::livewire.chat.partials.image', [ 'previousMessage' => $previousMessage, 'message' => $message, 'nextMessage' => $nextMessage, 'belongsToAuth' => $belongsToAuth, 'attachment' => $attachment ])
                                            @else
                                                {{-- Attachment is file --}}
                                                @include('wirechat::livewire.chat.partials.file', [ 'attachment' => $attachment, 'belongsToAuth' => $belongsToAuth, 'hasSolidColorTone' => $this->panel()->hasSolidColorTone() ])
                                            @endif
                                        </x-wirechat::attachment-bubble>

                                    @endif

                                    {{-- if message is emoji then don't show the styled messagebody layout --}}
                                    @if ($isEditing)
                                        <form wire:submit="updateMessage" wire:key="edit-{{ $message->id }}" dusk="edit_message_form"
                                            class="flex w-64 max-w-full flex-col gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-2 sm:w-96 dark:border-zinc-700 dark:bg-zinc-800">
                                            <textarea wire:model="editBody" rows="3" maxlength="{{ $this->panel()->getMaxMessageLength() }}"
                                                aria-label="{{ __('wirechat::chat.actions.edit_message.heading') }}"
                                                @if ($errors->has('editBody')) aria-invalid="true" aria-describedby="wc-edit-error-{{ $this->getId() }}" @endif
                                                x-data="wirechatEditor"
                                                x-on:keydown.enter="saveOnEnter($event)"
                                                x-on:keydown.escape.stop.prevent="$wire.cancelEditingMessage()"
                                                class="w-full resize-none rounded-lg border border-zinc-200 bg-white text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></textarea>
                                            @error('editBody')
                                                <p id="wc-edit-error-{{ $this->getId() }}" role="alert" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                            @enderror
                                            <div class="flex justify-end gap-2 text-sm">
                                                <button type="button" wire:click="cancelEditingMessage" class="rounded-md px-3 py-1 text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-700">
                                                    @lang('wirechat::chat.actions.edit_message.cancel')
                                                </button>
                                                <button type="submit" class="rounded-md bg-primary-600 px-3 py-1 font-medium text-white hover:bg-primary-700">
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

                                    @if ($message->isEdited())
                                        <span dusk="message_edited" @class(['text-[11px] text-zinc-500 dark:text-zinc-400', 'ml-auto' => $belongsToAuth])>
                                            {{ __('wirechat::chat.labels.edited') }}
                                        </span>
                                    @endif

                                    @if ($hasReactions && $message->reactions->isNotEmpty())
                                        <div dusk="message_reactions" wire:key="reactions-{{ $message->id }}" @class(['flex flex-wrap gap-1', 'justify-end' => $belongsToAuth])>
                                            @foreach ($reactionGroups as ['emoji' => $emoji, 'reactions' => $reactions, 'reactedByAuth' => $reactedByAuth, 'reactorNames' => $reactorNames])
                                                <button type="button" wire:key="reaction-{{ $message->id }}-{{ $emoji }}"
                                                    @if ($canReactToMessage && in_array($emoji, $reactionEmojis, true))
                                                        wire:click="reactToMessage(messageToken($event), @js($emoji))" wire:loading.attr="disabled" wire:target="reactToMessage"
                                                    @else
                                                        disabled
                                                    @endif
                                                    title="{{ $reactorNames }}"
                                                    aria-label="{{ $emoji }} {{ $reactions->count() }} {{ $reactorNames }}"
                                                    aria-pressed="{{ $reactedByAuth ? 'true' : 'false' }}"
                                                    @class([
                                                        'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-sm',
                                                        'border-primary-500 bg-primary-50 dark:bg-primary-950' => $reactedByAuth,
                                                        'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800' => ! $reactedByAuth,
                                                    ])>
                                                    <span>{{ $emoji }}</span>
                                                    <span class="text-xs text-zinc-600 dark:text-zinc-400">{{ $reactions->count() }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif

                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            @endforeach
        @endforeach


    @endif

    {{-- Cancel the flex gap and the marker's height to preserve the scroll range. --}}
    <div wire:key="history-tail" data-wc-history-tail aria-hidden="true" class="pointer-events-none -mt-1 -mb-px h-px shrink-0"></div>
</main>
