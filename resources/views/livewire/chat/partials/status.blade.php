{{-- Filled by the browser: what may be shown is decided per viewer on the server. --}}
@if ($conversation->isGroup() ? ($memberCount ?? null) !== null : $this->panel()->hasPresence() && ! $conversation->isSelfConversation())
    <span class="wc-status-line block h-4 min-w-0 overflow-hidden {{ ($centered ?? false) ? 'text-center' : 'text-start' }} text-xs font-normal leading-4 text-zinc-500 dark:text-zinc-400" wire:key="wc-presence-{{ $conversation->getKey() }}">
        @if ($this->panel()->hasPresence() && $this->panel()->hasBroadcasting())
            <span class="wc-typing" data-wc-typing="{{ $conversation->getKey() }}" data-wc-group="{{ $conversation->isGroup() ? 1 : 0 }}" wire:ignore hidden></span>
        @endif
        @if ($conversation->isGroup())
            <span class="wc-member-count" x-data="wirechatMemberCount(@js((string) $conversation->getKey()))" x-on:wc-member-count.window="update($event.detail)">{{ $memberCount }}</span>
        @endif
        @if ($this->panel()->hasPresence())
            <span @class(['wc-status', 'wc-status-person' => ! $conversation->isGroup()]) data-wc-status="{{ $conversation->getKey() }}" wire:ignore></span>
        @endif
    </span>
@endif
