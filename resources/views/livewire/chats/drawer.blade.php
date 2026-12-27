<div>
    @include('wirechat::livewire.scripts')


    <div
        data-modal-type="ChatListDrawer"
        id="chats-drawer{{ $embedded ? '-'.$this->getId() : '' }}"
        x-data="ChatListDrawer()"
        x-on:active-chat-list-drawer-component-changed.camel.window="onOpen($event)"
        x-on:close-chat-list-drawer.camel.window="onClose($event)"
        x-on:close.stop="closeDialog(true)"
        x-on:keydown.escape.stop="closeOnEscapeKey()"
        x-show="show"
        x-bind:data-wc-settings-window="show && settingsWindow ? '' : null"
        x-bind:aria-modal="show && settingsWindow ? 'true' : null"
        x-trap.inert.noscroll.noautofocus.noreturn="show && settingsWindow"
        {{-- WebKit does not focus a clicked button. Keep Enter on a search result anchored to the search field. --}}
        x-on:click.capture="focusSettingsButton($event)"
        x-on:click.self="settingsWindow && closeOnBackdrop()"
        class="pointer-events-none absolute inset-0 z-50 h-full overflow-y-auto"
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
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-full"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-full"
                class="relative h-full w-full overflow-x-hidden transition-all"
                id="chatsdrawer-container{{ $embedded ? '-'.$this->getId() : '' }}"
            >
                @foreach($drawerComponents as $id => $component)
                    <div
                        x-show="shouldShowDrawerComponent(@js($id))"
                        x-bind:inert="activeDrawerComponent !== @js($id)"
                        x-bind:class="drawerComponentTransitionClasses(@js($id))"
                        class="absolute inset-0 h-full w-full transition-all duration-300 ease-out"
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
