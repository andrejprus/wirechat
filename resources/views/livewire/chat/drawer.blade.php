<div>

    @script
        <script>
            window.ChatDrawer = () => ({
                @include('wirechat::livewire.modals.partials.drawer')
                closedEvent: 'chatDrawerClosed',
            });
        </script>
    @endscript

    <div
        data-modal-type="ChatDrawer"
        id="chat-drawer{{ $embedded ? '-'.$this->getId() : '' }}"
        x-data="ChatDrawer()"
        x-on:active-chat-drawer-component-changed.camel.window="onOpen($event)"
        x-on:close-chat-drawer.camel.window="onClose($event)"
        x-on:close.stop="closeDialog(true)"
        x-on:keydown.escape.stop="closeOnEscapeKey()"
        x-show="show"
        class="pointer-events-none absolute inset-0 z-50 h-full overflow-y-auto overscroll-contain"
        style="display: none;"
        tabindex="-1"
        role="dialog"
        x-bind:aria-labelledby="titleId"
        x-on:keydown.tab="wrapTab($event)"
    >
        <div class="pointer-events-auto relative h-full overflow-x-hidden bg-[var(--wc-light-primary)] text-left dark:bg-[var(--wc-dark-primary)] dark:text-white">
            <div x-show="show && showActiveComponent" x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-full"
                class="relative h-full w-full overflow-x-hidden overscroll-contain transition-all" id="chatmodal-container{{ $embedded ? '-'.$this->getId() : '' }}">
                @foreach($drawerComponents as $id => $component)
                    <div
                        x-show="shouldShowDrawerComponent(@js($id))"
                        x-bind:inert="activeDrawerComponent !== @js($id)"
                        x-bind:class="drawerComponentTransitionClasses(@js($id))"
                        class="absolute inset-0 h-full w-full overscroll-contain transition-all duration-300 ease-out"
                        x-ref="{{ $id }}"
                        wire:key="chat-drawer-{{ $id }}"
                    >
                        @livewire($component['name'], $component['arguments'], key($id))
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
