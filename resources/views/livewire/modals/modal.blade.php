<div>
    @include('wirechat::livewire.scripts')


    <div hidden wire:ignore data-wc-pending="dialog" class="group pointer-events-none fixed inset-0 z-[61]">
        <div class="wc-delay-in mx-auto mt-[15dvh] h-[min(26rem,70dvh)] w-[calc(100%-2rem)] overflow-hidden rounded-2xl wc-shadow-raised sm:max-w-lg">
            <x-wirechat::skeleton-cover shape="panel" :count="5" class="h-full group-data-[shape=info]:hidden group-data-[shape=settings]:hidden" />
            <x-wirechat::skeleton-cover shape="info" :count="2" class="hidden h-full group-data-[shape=info]:block" />
            <x-wirechat::skeleton-cover shape="settings" :count="2" class="hidden h-full group-data-[shape=settings]:block" />
        </div>
    </div>

    <div x-data="WirechatModal()"
            x-on:wc-panel-denied.window="onPanelDenied($event)"
            x-on:active-wirechat-modal-component-changed.camel.window="onOpen($event)"
            x-on:close-wirechat-modal.camel.window="onClose($event)"
            x-on:close.stop="closeDialog(true)"
            x-on:keydown.escape.stop="closeOnEscapeKey()"
            tabindex="-1"
        x-show="show" class="fixed   inset-0 z-[60] overflow-y-auto overscroll-contain" style="display: none;"
            {{-- A page that is a window of its own takes the whole screen, as the settings do. --}}
            data-wc-modal-host x-bind:data-wc-settings-window="settingsWindow && (show || previousDrawerComponent) ? '' : null">
        <div class="flex items-end   justify-center min-h-screen px-4 pt-4 pb-10 text-center sm:block sm:p-0">
            <div x-show="show" x-on:click="closeOnBackdrop()" x-transition:enter="wc-enter"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="wc-leave" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 z-0 transition-all">
                <div class="absolute inset-0 bg-zinc-900/40 backdrop-blur-[2px] dark:bg-black/60"></div>
            </div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen " aria-hidden="true">&#8203;</span>

            <div x-show="show"
                x-transition:enter="wc-enter"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="wc-leave"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"

                class="relative z-10 inline-grid grid-cols-1 align-bottom wc-scrollbar-theme rounded-2xl text-left overflow-hidden wc-shadow-raised transform transition-all sm:my-8 sm:align-middle w-full sm:max-w-lg"
                id="chat-dialog-container" x-trap.noscroll.noreturn.noautofocus="show" role="dialog" data-wc-dialog tabindex="-1" aria-modal="true" x-bind:aria-labelledby="titleId">
                @foreach($components as $id => $component)
                    <div
                        x-show="shouldShowDrawerComponent(@js($id))"
                        data-wc-pane="{{ $id }}"
                        x-bind:data-wc-entering="transitioningDrawerComponent && activeModalComponent === @js($id) ? '' : null"
                        class="relative col-start-1 row-start-1 min-w-0"
                        x-bind:inert="activeModalComponent !== @js($id)"
                        x-on:close-chat-drawer.camel="onClose($event)"
                        x-ref="{{ $id }}"
                        wire:key="modal-{{ $id }}"
                        @isset($component['modalAttributes']['widgetId'])
                            data-wc-widget-owner="{{ $component['modalAttributes']['widgetId'] }}"
                            x-on:open-chat="scopeChat($event, $el.dataset.wcWidgetOwner)"
                        @endisset
                    >
                        @livewire($component['name'], $component['arguments'], key($id))
                    </div>
                @endforeach
            </div>
        </div>
    </div>


</div>
