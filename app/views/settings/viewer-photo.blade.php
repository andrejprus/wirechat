<span class="relative shrink-0">
    <x-wirechat::avatar :src="$viewerIdentity['avatar']" class="size-9" />
    @if ($this->panel()->hasPresence())
        {{-- The viewer has the page open. A browser that lost the network says nothing. --}}
        <span class="wc-online-dot" wire:offline.class="hidden">
            <span class="sr-only">{{ __('wirechat::presence.status.online') }}</span>
        </span>
    @endif
</span>
