<span class="relative shrink-0">
    <x-wirechat::avatar :src="$viewerIdentity['avatar']" class="size-9" />
    @if ($this->panel()->hasPresence())
        {{-- The viewer has the page open. A browser that lost the network says nothing. --}}
        <span class="wc-online-dot" wire:offline.class="hidden">
            <span class="sr-only">{{ __('wirechat::presence.status.online') }}</span>
        </span>
    @endif
</span>
<span class="block min-w-0 flex-1">
    <span class="sr-only">{{ __('app::auth.signed_in_as') }}</span>
    <span class="block truncate text-sm font-semibold text-zinc-900 dark:text-white" dir="auto" title="{{ $viewerIdentity['name'] }}">{{ $viewerIdentity['name'] }}</span>
    @if ($viewerIdentity['username'] ?? $viewerIdentity['email'])
        <span class="block truncate text-xs text-zinc-600 dark:text-zinc-400" dir="ltr">{{ $viewerIdentity['username'] ?? $viewerIdentity['email'] }}</span>
    @endif
</span>
