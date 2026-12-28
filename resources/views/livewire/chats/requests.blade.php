<div class="flex min-h-full flex-col bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
    @include('wirechat::livewire.scripts')
    <header class="sticky top-0 z-10 border-b border-zinc-200 bg-zinc-50/95 px-4 py-3 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/95">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="truncate text-left text-lg font-semibold" dusk="requests-heading">
                    {{ __('wirechat::chats.requests.heading') }}
                </h2>
                <p class="mt-0.5 text-left text-sm text-zinc-500 dark:text-zinc-400" dusk="requests-description">
                    {{ __('wirechat::chats.requests.labels.description') }}
                </p>
            </div>

            <x-wirechat::button
                variant="plain"
                x-on:click="$wire.dispatch('closeChatListDrawer')"
                class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                aria-label="{{ __('wirechat::chats.requests.actions.close.label') }}"
            >
                <x-wirechat::icons.x class="size-5" />
            </x-wirechat::button>
        </div>
    </header>


    <div class="border-b border-zinc-200 px-4 dark:border-zinc-800">
        <div
            class="flex gap-5"
            x-data="wirechatRequestTabs"
            role="tablist"
            aria-label="{{ __('wirechat::chats.requests.heading') }}"
            dusk="requests-tabs"
        >
            <x-wirechat::request-tab tab="incoming" other="outgoing" :active="$isIncomingTab" :count="$incomingRequests->count()" icon="inbox"
                :id="'wc-requests-incoming-'.$this->getId()" :panel-id="'wc-requests-panel-'.$this->getId()" />
            <x-wirechat::request-tab tab="outgoing" other="incoming" :active="! $isIncomingTab" :count="$outgoingRequests->count()" icon="send" :icon-mirror="true"
                :id="'wc-requests-outgoing-'.$this->getId()" :panel-id="'wc-requests-panel-'.$this->getId()" />
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overscroll-contain px-4" role="tabpanel" id="wc-requests-panel-{{ $this->getId() }}"
        aria-labelledby="wc-requests-{{ $isIncomingTab ? 'incoming' : 'outgoing' }}-{{ $this->getId() }}">
        @if (! $hasRequests)
            <div class="flex min-h-40 items-center justify-center text-center" dusk="requests-empty-state">
                <p class="max-w-64 text-sm font-normal leading-5 text-zinc-500 dark:text-zinc-400">
                    {{ __('wirechat::chats.requests.labels.empty_state') }}
                </p>
            </div>
        @elseif ($currentRequests->isEmpty())
            <div class="flex min-h-40 items-center justify-center text-center" dusk="tab-empty-state">
                <p class="max-w-64 text-sm font-normal leading-5 text-zinc-500 dark:text-zinc-400">
                    {{ $this->currentEmptyState }}
                </p>
            </div>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($requestRows as ['request' => $request, 'peer' => $peer, 'preview' => $preview])

                    <x-wirechat::button
                        variant="plain"
                        wire:key="request-{{ $request->id }}"
                        wire:click="openConversation({{ json_encode($request->id) }})"
                        wire:loading.attr="disabled" wire:target="openConversation"
                        class="flex w-full items-start gap-3 py-3.5 text-left transition hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60"
                    >
                        <x-wirechat::avatar :src="$peer?->wirechat_avatar_url ?? null" class="size-10 shrink-0" />

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-3">
                                <h4 class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $peer?->wirechat_name }}
                                </h4>

                                @if ($isIncomingTab)
                                    <span class="shrink-0 text-xs text-zinc-600 dark:text-zinc-400">
                                        {{ optional($request->created_at)->diffForHumans() }}
                                    </span>
                                @else
                                    <span class="shrink-0 text-xs text-zinc-600 dark:text-zinc-400">
                                        {{ __('wirechat::chats.requests.labels.pending') }}
                                    </span>
                                @endif
                            </div>

                            @if (filled($peer?->wirechat_visible_subtitle))
                                <p class="mt-1 truncate text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $peer?->wirechat_visible_subtitle }}
                                </p>
                            @endif

                            <p class="mt-1 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $preview }}
                            </p>
                        </div>
                    </x-wirechat::button>
                @endforeach
            </div>
        @endif
    </div>
</div>
