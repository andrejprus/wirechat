@use('Wirechat\Wirechat\Helpers\Helper')
@use('Wirechat\Wirechat\Facades\Wirechat')

<div x-data="wirechatChat(@js($conversation->id), @js($this->panel()->hasBroadcasting()), @js($hasEmojiPicker))"
    @wc-panel-denied.window="onPanelDenied($event)"
    x-show.important="!accessDenied" class="{{ trim('w-full transition wc-scrollbar-theme bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] overflow-hidden h-full relative '.$this->getUiClass()) }}"
    style="{{ trim(implode(' ', array_filter(['contain:content;', $this->getUiStyles()]))) }}">

    {{-- Inside the root element: anything before it confuses Livewire when the chat is a child. --}}
    @include('wirechat::livewire.recheck-access')

    <div data-wc-incoming role="status" aria-live="polite" aria-atomic="true" class="sr-only">
        @isset($incomingMessageId)
            <span wire:key="incoming-{{ $incomingMessageId }}">{{ __('wirechat::chats.settings.notifications.preview_disabled.private_title') }}</span>
        @endisset
    </div>

    <div class=" flex flex-col  grow h-full   relative ">
        {{-- ---------- --}}
        {{-- --Header-- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.header', [ 'conversation' => $conversation, 'receiver' => $receiver])
        {{-- ---------- --}}
        {{-- -Body----- --}}
        {{-- ---------- --}}
        @include('wirechat::livewire.chat.partials.body', [ 'conversation' => $conversation, 'authParticipant' => $authParticipant, 'loadedMessages' => $loadedMessages, 'isPrivate' => $conversation->isPrivate(), 'isGroup' => $conversation->isGroup(), 'receiver' => $receiver])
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
