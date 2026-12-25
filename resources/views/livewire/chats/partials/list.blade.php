@use('Wirechat\Wirechat\Facades\Wirechat')
@use('Wirechat\Wirechat\Support\Enums\UnreadIndicatorType')

@php
$unreadIndicatorType = $this->panel()->getUnreadIndicatorType();
@endphp

<ul wire:loading.delay.long.remove wire:target="search" class="px-2 grid grid-cols-1 w-full gap-0.5">
    @foreach ($conversations as $key=> $conversation)
    @php
    //$receiver =$conversation->getReceiver();
    $group = $conversation->isGroup() ? $conversation->group : null;
    $receiver = $conversation->isGroup() ? null : ($conversation->isPrivate() ? $conversation->peer_participant?->participantable : $this->auth);
    //$receiver = $conversation->isGroup() ? null : ($conversation->isPrivate() ? $conversation->peerParticipant()?->participantable : $this->auth);
    $lastMessage = $conversation->lastMessage;
    $belongsToAuth = $lastMessage?->belongsToAuth();
    $unreadIndicatorCount = $unreadIndicatorType === UnreadIndicatorType::Count
        ? (int) $conversation->getAttribute('unread_messages_count')
        : null;
    $hasUnreadMessages = $unreadIndicatorType === UnreadIndicatorType::Count
        ? $unreadIndicatorCount > 0
        : (bool) $conversation->getAttribute('has_unread_messages');
    $unreadIndicatorKey = $unreadIndicatorType === UnreadIndicatorType::Count
        ? $unreadIndicatorCount
        : (int) $hasUnreadMessages;
    $showUnreadStatus = $this->panel()->hasUnreadIndicator()
        && $lastMessage != null
        && $hasUnreadMessages
        && $selectedConversationId != $conversation->id;
    $chatRoute = $this->panel()->chatRouteIfRegistered($conversation->id);
    $useInternalChatNavigation = $widget || $chatRoute === null;


    @endphp

    <li x-data="{
        conversationID: @js($conversation->id),
        handleChatOpened(event) {
            if (event.detail.conversation== this.conversationID) {
                selectedConversationId = event.detail.conversation;
            }
            $wire.selectedConversationId= event.detail.conversation;
        },
        handleChatClosed(event) {
            $wire.selectedConversationId = null;
            selectedConversationId = null;
        }
    }"
    data-show-unread-status="{{ $showUnreadStatus ? '1' : '0' }}"

    id="conversation-{{ $conversation->id }}"
        wire:key="conversation-em-{{ $conversation->id }}-{{ $lastMessage?->id ?? 'none' }}-{{ $unreadIndicatorKey }}"
        x-on:chat-opened.window="handleChatOpened($event)"
        x-on:chat-closed.window="handleChatClosed($event)">
        <a @if ($useInternalChatNavigation) tabindex="0"
        role="button"
        dusk="openChatWidgetButton"
        data-internal-chat-action="true"
        @click="$dispatch('open-chat',{conversation:@js($conversation->id)})"
        @keydown.enter="$dispatch('open-chat',{conversation:@js($conversation->id)})"
        @keydown.space.prevent="$dispatch('open-chat',{conversation:@js($conversation->id)})"
        @else
        wire:navigate
         href="{{ $chatRoute }}" @endif
            class="flex items-center gap-3 px-2 py-2.5 dark:hover:bg-[var(--wc-dark-secondary)]/60 hover:bg-[var(--wc-light-secondary)]/60 rounded-2xl transition-colors duration-150 relative w-full cursor-pointer outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="$wire.selectedConversationId == conversationID &&
                'dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)]'">

            <div class="shrink-0">
                <x-wirechat::avatar key="chat-list-conversation-{{ $conversation->id }}" wire:key="chatslist-key-{{ $conversation->id }}" disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                    group="{{ $conversation->isGroup() }}"
                    :src="$group ? $group?->cover_url : $receiver?->wirechat_avatar_url ?? null" class="w-12 h-12" />
            </div>

            <aside class="flex min-w-0 flex-1 items-center gap-2">
                <div class="relative min-w-0 flex-1 overflow-hidden leading-5">

                    {{-- name --}}
                    <div class="flex gap-1 mb-0.5 w-full items-center">
                        <h6 class="truncate text-[15px] font-semibold text-zinc-900 dark:text-zinc-50">
                            {{ $group ? $group?->name : $receiver?->wirechat_name }}
                        </h6>

                        @if ($conversation->isSelfConversation())
                            <span class="text-[15px] font-medium dark:text-white">({{__('wirechat::chats.labels.you')  }})</span>
                        @endif

                    </div>

                    {{-- Message body --}}
                    @if ($lastMessage != null)
                        @include('wirechat::livewire.chats.partials.message-body')
                    @endif

                </div>

                {{-- Read status --}}
                {{-- Only show if AUTH is NOT onwer of message --}}
                <div @class(['flex shrink-0 justify-end', 'min-w-2.5' => $this->panel()->hasUnreadIndicator()])>
                @if ($showUnreadStatus)
                    @if ($unreadIndicatorType === UnreadIndicatorType::Count)
                        <div x-show="selectedConversationId != conversationID" dusk="unreadMessagesCount" class="flex shrink-0 flex-col items-end text-center">
                            <span class="sr-only">{{ __('wirechat::chat.accessibility.unread_count') }}</span>
                            <span
                                class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-(--wc-primary-600) px-1.5 text-[11px] font-semibold leading-none tabular-nums text-white"
                            >
                                {{ $unreadIndicatorCount }}
                            </span>
                        </div>
                    @else
                        <div x-show="selectedConversationId != conversationID" dusk="unreadMessagesDot" class="flex shrink-0 items-center">
                            {{-- Dots icon --}}
                            <span dusk="unreadDotItem" class="sr-only">{{ __('wirechat::chat.accessibility.unread_dot') }}</span>
                            <svg @style(['color:var(--wc-brand-primary)']) xmlns="http://www.w3.org/2000/svg" width="10" height="10"
                                fill="currentColor" class="bi bi-dot size-2.5" viewBox="6.5 6.5 3 3">
                                <path d="M8 9.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z" />
                            </svg>

                        </div>
                    @endif
                @endif
                </div>


            </aside>
        </a>

    </li>
    @endforeach

</ul>
