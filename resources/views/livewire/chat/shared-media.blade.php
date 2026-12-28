{{-- Everything shared in the chat: a tab per kind, month by month. --}}
<div id="{{ $this->wirechatElementId('shared-media') }}" class="flex min-h-full flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]">
    <x-wirechat::info.header :title="__('wirechat::chat.search.shared')" :title-id="'wc-title-'.$this->getId()" :back="true" />

    @if ($sharedEnabled)
        @include('wirechat::livewire.scripts')
        <section x-data="wirechatSharedMedia" wire:ignore wire:key="wc-shared-all-{{ $conversation->getKey() }}" dusk="shared-window"
            data-url="{{ $sharedUrl }}" data-conversation="{{ $conversation->getKey() }}" data-tab="{{ $tab }}" data-summary="1" class="flex w-full flex-col">
            <x-wirechat::shared.state type="loading" :label="__('wirechat::chat.accessibility.loading')" shape="grid" :count="12" x-show="!ready && !failed" />
            <x-wirechat::shared.state type="error" :label="__('wirechat::shared.failed')" x-show="!ready && failed" x-cloak />
            <x-wirechat::shared.state type="empty" :label="__('wirechat::shared.nothing')" x-show="nothing" x-cloak />

            <x-wirechat::shared.tabs :label="__('wirechat::chat.search.shared')" x-show="ready && !nothing" x-cloak>
                @foreach ($sharedTabs as $sharedTab)
                    <x-wirechat::shared.tab :kind="$sharedTab['kind']" :label="$sharedTab['label']" :controls="'wc-shared-'.$this->getId()" />
                @endforeach
            </x-wirechat::shared.tabs>

            <div role="tabpanel" id="wc-shared-{{ $this->getId() }}" data-tabs="wc-shared-{{ $this->getId() }}" tabindex="0" x-show="ready && !nothing" x-cloak
                x-bind:aria-labelledby="$el.dataset.tabs + '-' + tab" x-bind:aria-busy="loading.toString()" class="outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500">
                <x-wirechat::shared.search :label="__('wirechat::chat.search.file_name')" x-show="tab === 'files' || tab === 'music'" />

                <template x-if="tab === 'media' || tab === 'gif'">
                    <div>
                        <template x-for="group in months" :key="group.month">
                            <div>
                                <h4 class="px-3 py-2 text-xs font-semibold capitalize text-zinc-500 dark:text-zinc-400" x-text="group.month"></h4>
                                <div class="grid grid-cols-[repeat(auto-fill,minmax(6rem,1fr))] gap-0.5">
                                    <template x-for="item in group.items" :key="item.id">
                                        <x-wirechat::shared.thumb dusk="shared-thumb" />
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="tab !== 'media' && tab !== 'gif'">
                    <div>
                        <template x-for="group in months" :key="group.month">
                            <div>
                                <h4 class="px-3 pt-3 pb-1 text-xs font-semibold capitalize text-zinc-500 dark:text-zinc-400" x-text="group.month"></h4>
                                <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                    <template x-for="item in group.items" :key="item.id">
                                        <x-wirechat::shared.row :download="$sharedDownload" />
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </template>

                <x-wirechat::shared.state type="loading" shape="grid" :count="8" :label="__('wirechat::chat.accessibility.loading')" x-show="loading && (tab === 'media' || tab === 'gif')" x-cloak />
                <x-wirechat::shared.state type="loading" :label="__('wirechat::chat.accessibility.loading')" x-show="loading && tab !== 'media' && tab !== 'gif'" x-cloak />
                <x-wirechat::shared.state type="empty" :label="__('wirechat::chat.search.none')" x-show="!loading && !failed && !items.length" x-cloak />
                <x-wirechat::shared.state type="error" :label="__('wirechat::shared.failed')" x-show="failed && ready" x-cloak />
            </div>
            <div x-ref="more" class="h-6"></div>
        </section>
    @endif
</div>
