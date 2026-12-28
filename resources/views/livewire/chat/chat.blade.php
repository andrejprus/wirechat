<div x-data="wirechatChat(@js($conversation->id), @js($this->panel()->hasBroadcasting()), @js($hasEmojiPicker))"
    data-wc-chat-root
    data-wc-presence-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}"
    @wc-panel-denied.window="onPanelDenied($event)"
    @wc-jump.window="jumpHere($event)"
    x-show.important="!accessDenied" class="{{ trim('w-full transition wc-scrollbar-theme bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] overflow-hidden h-full relative '.$this->getUiClass()) }}"
    style="{{ trim(implode(' ', array_filter(['contain:content;', $this->getUiStyles()]))) }}">

    {{-- Inside the root element: anything before it confuses Livewire when the chat is a child. --}}
    @include('wirechat::livewire.recheck-access')
    @if ($hasChatLock ?? false)
        <template x-data="wirechatChatLock"></template>
    @endif
    @include('wirechat::livewire.presence')
    @include('wirechat::livewire.chat.partials.media-viewer')
    @if ($this->panel()->hasDeleteMessageActions())
        @include('wirechat::livewire.chat.partials.delete-dialog')
    @endif
    @if ($this->panel()->hasMessageQuoteAction())
        @include('wirechat::livewire.chat.partials.quote-dialog')
    @endif

    @if ($this->panel()->hasMessageForwarding() || $this->panel()->hasDeleteMessageActions())
        @include('wirechat::livewire.chat.partials.forward-selection')
    @endif

    <div data-wc-incoming role="status" aria-live="polite" aria-atomic="true" class="sr-only">
        @isset($incomingMessageId)
            <span wire:key="incoming-{{ $incomingMessageId }}">{{ __('wirechat::chats.settings.notifications.preview_disabled.private_title') }}</span>
        @endisset
    </div>

    <div x-data="wirechatDropZone" data-unavailable="{{ __('wirechat::chat.drop.unavailable') }}"
        x-on:dragenter="dragEnter($event)" x-on:dragover="dragOver($event)" x-on:dragleave="dragLeave($event)" x-on:drop="drop($event)"
        class=" flex flex-col  grow h-full   relative ">
        <div x-cloak x-show="over" dusk="drop-overlay" class="pointer-events-none absolute inset-2 z-60 flex items-center justify-center rounded-2xl border-2 border-dashed border-primary-500 bg-white/90 p-4 text-center text-base font-medium text-zinc-800 dark:bg-zinc-900/90 dark:text-zinc-100">
            {{ __('wirechat::chat.drop.here') }}
        </div>
        {{-- ---------- --}}
        {{-- --Header-- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.header', [ 'conversation' => $conversation, 'receiver' => $receiver])
        @if ($this->panel()->hasMessageSearch())
            @include('wirechat::livewire.chat.partials.search-bar', ['searchUrl' => route('wirechat.search.'.$this->panel()->getId().'.chat', ['conversation' => $conversation->getKey()], false)])
        @endif
        @if ($this->panel()->hasMessagePinning())
            @include('wirechat::livewire.chat.partials.pinned-bar', ['pinState' => $this->pinState, 'pinnedMessages' => $this->pinnedMessages, 'currentPin' => $this->pinnedMessages->isEmpty() ? null : $this->pinnedMessages[$this->pinIndex % $this->pinnedMessages->count()], 'attachmentsHidden' => $this->attachmentsHidden])
        @endif
        {{-- Nothing by default. A host can add this view, for example for a reminder about this chat. --}}
        @includeIf('wirechat::livewire.chat.partials.notice')
        {{-- ---------- --}}
        {{-- -Body----- --}}
        {{-- ---------- --}}
        @if ($this->panel()->hasMessageReactions())
            @include('wirechat::livewire.chat.partials.reactions-dialog', ['quickReaction' => $this->quickReaction, 'reactionEmojis' => $this->panel()->getReactionEmojis()])
        @endif
        @if ($this->offersFirstUnread())
            @include('wirechat::livewire.chat.partials.first-unread')
        @endif
        @include('wirechat::livewire.chat.partials.body', [ 'conversation' => $conversation, 'authParticipant' => $authParticipant, 'loadedMessages' => $loadedMessages, 'isPrivate' => $conversation->isPrivate(), 'isGroup' => $conversation->isGroup(), 'receiver' => $receiver])
        @include('wirechat::livewire.chat.partials.scroll-latest')
        @include('wirechat::livewire.chat.partials.next-unread')
        {{-- ---------- --}}
        {{-- -Footer--- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.footer', [ 'conversation' => $conversation, 'authParticipant' => $authParticipant, 'media' => $media, 'files' => $files, 'replyMessage' => $replyMessage])

    </div>
    {{-- Widget mode keeps a single shared drawer in the widget shell so chat refreshes do not tear it down. --}}
    @unless($this->isWidget())
        {{-- Without its own key Livewire derives one from the wire:key of the messages above, and a new message would remount the drawer, closing it. --}}
        <livewire:wirechat.chat.drawer :panel="$this->panel" wire:key="chat-drawer" />
    @endunless

    <x-wirechat::live class="!top-16" :config="$this->liveUpdatesConfig()" />
</div>
