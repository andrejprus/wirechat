<aside data-wc-chat-list-pane @class(['h-full shrink-0 md:grid md:w-auto', 'hidden' => $vueChat['open'], 'grid w-full' => ! $vueChat['open']])>
    <div class="bg-inherit border-r border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] dark:bg-inherit relative w-full h-full md:w-[360px] lg:w-[400px] xl:w-[500px] shrink-0 overflow-y-auto">
        @include('wirechat::livewire.chats.vue-list')
    </div>
</aside>

<div data-wc-welcome @class(['contents' => ! $vueChat['open'], 'hidden' => $vueChat['open']])>
    @include('wirechat::livewire.pages.partials.welcome-pane', ['isMain' => false, 'panel' => $vueChat['panel']])
</div>

<div data-wc-main data-wc-vue-main @class(['relative w-full grow h-full min-h-0 overflow-hidden', 'hidden' => ! $vueChat['open']]) style="contain:content" data-wc-presence-scope="{{ $vueChat['scope'] }}">
    <div data-wc-vue="chats.chat" data-wc-state="{{ $vueChat['state'] }}" wire:ignore class="h-full">
        <x-wirechat::skeleton-cover shape="chat" class="h-full" />
    </div>
    <livewire:wirechat.chat.drawer :panel="$vueChat['panel']->getId()" wire:key="chat-drawer" />
</div>
