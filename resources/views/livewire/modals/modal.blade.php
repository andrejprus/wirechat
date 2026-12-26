<div>

    @script
        <script>
            window.WirechatModal = () => ({
                @include('wirechat::livewire.modals.partials.dialog')
                entriesProperty: 'components',
                activeProperty: 'activeComponent',
                closedEvent: 'wireChatModalClosed',
                get activeModalComponent() {
                    return this.activeId;
                },
            });
        </script>
    @endscript

    <div x-data="WirechatModal()"
            x-on:active-wirechat-modal-component-changed.camel.window="onOpen($event)"
            x-on:close-wirechat-modal.camel.window="onClose($event)"
            x-on:close.stop="closeDialog(true)"
            x-on:keydown.escape.stop="closeOnEscapeKey()"
            tabindex="-1"
        x-show="show" class="fixed   inset-0 z-[60] overflow-y-auto" style="display: none;">
        <div class="flex items-end   justify-center min-h-screen px-4 pt-4 pb-10 text-center sm:block sm:p-0">
            <div x-show="show" x-on:click="closeOnBackdrop()" x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 z-0 transition-all">
                <div class="absolute inset-0 bg-zinc-900/40 backdrop-blur-[2px] dark:bg-black/60"></div>
            </div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen " aria-hidden="true">&#8203;</span>

            <div x-show="show"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"

                class="relative z-10 inline-block align-bottom wc-scrollbar-theme rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle w-full sm:max-w-lg"
                id="chat-dialog-container" x-trap.noscroll.noreturn.noautofocus="show" role="dialog" aria-modal="true" x-bind:aria-labelledby="titleId">
                @foreach($components as $id => $component)
                    <div
                        x-show="activeModalComponent === @js($id)"
                        x-bind:inert="activeModalComponent !== @js($id)"
                        x-ref="{{ $id }}"
                        wire:key="modal-{{ $id }}"
                        @isset($component['modalAttributes']['widgetId'])
                            data-wc-widget-owner="{{ $component['modalAttributes']['widgetId'] }}"
                            x-on:open-chat="
                                if ($event.detail?.conversation != null) {
                                    $event.detail.arguments = { ...$event.detail.arguments, widgetId: $el.dataset.wcWidgetOwner };
                                }
                            "
                        @endisset
                    >
                        @livewire($component['name'], $component['arguments'], key($id))
                    </div>
                @endforeach
            </div>
        </div>
    </div>


</div>
