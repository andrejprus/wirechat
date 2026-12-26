<div>
    @script
        <script>
            window.ChatListDrawer = () => ({
                @include('wirechat::livewire.modals.partials.drawer')
                closedEvent: 'chatsDrawerClosed',
                settingsWindow: false,
                stopSaving: null,
                configureWindow(entry) {
                    this.settingsWindow = entry.modalAttributes.settingsWindow === true && ![true, 1, '1'].includes(entry.arguments?.widget);
                },
                findOpener() {
                    const active = document.activeElement;
                    const trigger = active?.closest('[x-ref="button"]')?.querySelector('[aria-expanded]');
                    return trigger ?? (active === document.body
                        ? this.$wire.$el.parentElement?.querySelector('header button[aria-expanded]')
                        : active);
                },
                fallbackOpener() {
                    const host = this.$el.closest('[data-wc-widget]') ?? document;
                    return host.querySelector('[dusk="return_to_home_button_dispatch"], #chatReturn');
                },
                holdFocusWhileSaving(event) {
                    // Livewire temporarily disables the button, which drops keyboard focus to the body.
                    const control = event.target;
                    if (!control.disabled || event.relatedTarget) return;
                    const row = control.closest('[data-wc-setting], [data-wc-settings-form]');
                    if (!row) return;

                    this.stopSaving?.();
                    row.focus({ preventScroll: true });
                    const ready = new MutationObserver(() => {
                        if (control.disabled) return;
                        stop();
                        if (document.activeElement === row) {
                            (row.querySelector('[aria-invalid="true"]') ?? control).focus({ preventScroll: true });
                        }
                    });
                    const stop = () => {
                        ready.disconnect();
                        row.removeEventListener('blur', stop);
                        this.stopSaving = null;
                    };
                    this.stopSaving = stop;
                    ready.observe(control, { attributes: true, attributeFilter: ['disabled'] });
                    row.addEventListener('blur', stop, { once: true });
                },
            });
        </script>
    @endscript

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
        x-on:click.capture="if ($event.detail > 0) $event.target.closest('.wc-settings-page button')?.focus({ preventScroll: true })"
        x-on:click.self="if (settingsWindow) closeOnBackdrop()"
        class="pointer-events-none absolute inset-0 z-50 h-full overflow-y-auto"
        style="display: none;"
        tabindex="-1"
        role="dialog"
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
