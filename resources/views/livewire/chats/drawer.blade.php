<div>
    @include('wirechat::livewire.scripts')


    <div hidden wire:ignore data-wc-pending="dialog" class="group pointer-events-none absolute inset-0 z-50">
        <x-wirechat::skeleton-cover shape="panel" class="h-full group-data-[shape=info]:hidden group-data-[shape=settings]:hidden" />
        <x-wirechat::skeleton-cover shape="info" :count="3" class="hidden h-full group-data-[shape=info]:block" />
        <x-wirechat::skeleton-cover shape="settings" :count="3" class="hidden h-full group-data-[shape=settings]:block" />
    </div>

    <div
        data-modal-type="ChatListDrawer"
        id="chats-drawer{{ $embedded ? '-'.$this->getId() : '' }}"
        x-data="ChatListDrawer()"
        x-on:active-chat-list-drawer-component-changed.camel.window="onOpen($event)"
        x-on:close-chat-list-drawer.camel.window="onClose($event)"
        x-on:close.stop="closeDialog(true)"
        x-on:keydown.escape.stop="closeOnEscapeKey()"
        x-show="show"
        x-bind:data-wc-settings-window="settingsWindow && (show || previousDrawerComponent) ? '' : null"
        x-bind:data-wc-open="show ? '' : null"
        x-bind:aria-modal="modalWindow ? 'true' : null"
        x-trap.inert.noscroll.noautofocus.noreturn="modalWindow"
        {{-- WebKit does not focus a clicked button. Keep Enter on a search result anchored to the search field. --}}
        x-on:click.capture="focusSettingsButton($event)"
        class="pointer-events-none absolute inset-0 z-50 h-full overflow-y-auto overscroll-contain"
        style="display: none;"
        tabindex="-1"
        role="dialog" data-wc-dialog
        x-bind:aria-labelledby="titleId"
        x-on:keydown.tab="wrapTab($event)"
        x-on:focusout="holdFocusWhileSaving($event)"
    >
        <div class="pointer-events-auto relative h-full overflow-x-hidden bg-[var(--wc-light-primary)] text-left dark:bg-[var(--wc-dark-primary)]">
            <div
                x-show="show && showActiveComponent"
                x-transition:enter="wc-enter"
                x-transition:enter-start="opacity-0 translate-x-full"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="wc-leave"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-full"
                class="relative h-full w-full overflow-x-hidden transition-all"
                id="chatsdrawer-container{{ $embedded ? '-'.$this->getId() : '' }}"
            >
                @foreach($panes as $id => $component)
                    <div
                        x-show="shouldShowDrawerComponent(@js($id))"
                        x-bind:inert="drawerComponentIsInert(@js($id))"
                        data-wc-pane="{{ $id }}"
                        x-bind:data-wc-entering="transitioningDrawerComponent && activeDrawerComponent === @js($id) ? '' : null"
                        x-bind:data-wc-leaving="previousDrawerComponent === @js($id) ? '' : null"
                        x-bind:data-wc-closing="!show && previousDrawerComponent === @js($id) ? '' : null"
                        class="absolute inset-0 h-full w-full"
                        x-ref="{{ $id }}"
                        wire:key="chat-list-drawer-{{ $id }}"
                    >
                        @livewire($component['name'], $component['arguments'], key($id))
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
