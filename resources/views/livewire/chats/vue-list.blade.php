<div data-wc-presence-scope="{{ $vueList['scope'] }}" class="relative h-full w-full overflow-hidden">
    <livewire:wirechat.chats.drawer :panel="$vueList['panel']->getId()" wire:key="chats-drawer" />

    <div data-wc-vue="chats.list" data-wc-state="{{ $vueList['state'] }}" data-wc-presence-scope="{{ $vueList['scope'] }}" wire:ignore
        class="wc-gradient-pane relative flex flex-col bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] transition-all h-full overflow-hidden w-full">
        <x-wirechat::skeleton-cover shape="rows" :count="6" class="h-full" />
    </div>

    @include('wirechat::livewire.presence', ['presencePanel' => $vueList['panel']])

    @if ($vueList['messageSearch'])
        @include('wirechat::livewire.chats.partials.message-search', $vueList['messageSearch'])
    @endif
</div>
