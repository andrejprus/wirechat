{{-- Filled by the browser: what may be shown is decided per viewer on the server. --}}
@if ($this->panel()->hasPresence() && ! $conversation->isSelfConversation())
    <span class="block truncate text-start text-xs font-normal leading-4 text-zinc-500 dark:text-zinc-400" wire:key="wc-presence-{{ $conversation->getKey() }}">
        @if ($this->panel()->hasBroadcasting())
            <span class="wc-typing" data-wc-typing="{{ $conversation->getKey() }}" data-wc-group="{{ $conversation->isGroup() ? 1 : 0 }}" wire:ignore hidden></span>
        @endif
        <span class="wc-status" data-wc-status="{{ $conversation->getKey() }}" wire:ignore></span>
    </span>
@endif
