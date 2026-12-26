
{{-- The query container: the breakpoints below measure the widget including its border. --}}
<div class="@container h-full" data-wc-widget x-data="{ accessDenied: false }"
    @wc-panel-denied.window="if ($event.detail?.panel === $wire.panel && $event.detail?.viewer === $wire.wirechatViewer) accessDenied = true"
    x-show.important="!accessDenied">
    @script
        <script>
            window.ChatWidget = () => ({
                show: false,
                activeWidgetComponent: false,
                conversation: null,
                focusOnClose: null,
                frame: null,
                generation: 0,

                init() {
                    this.$watch('$wire.activeWirechatWidgetComponent', id => {
                        if (!id) {
                            this.closeWidget(false);
                            this.restoreRowFocus();
                        }
                    });
                    if (this.$wire.activeWirechatWidgetComponent) {
                        this.setActiveWidgetComponent(this.$wire.activeWirechatWidgetComponent);
                    }
                },
                destroy() {
                    this.cancelPending();
                },
                cancelPending() {
                    this.generation++;
                    cancelAnimationFrame(this.frame);
                },
                accepts(event) {
                    const source = event.target.closest?.('[data-wc-widget]');
                    const owner = event.detail?.arguments?.widgetId ?? event.target.closest?.('[data-wc-widget-owner]')?.dataset?.wcWidgetOwner;
                    const panel = event.detail?.arguments?.panel ?? event.detail?.panel;
                    const conversation = event.detail?.conversation;
                    return (!source || source === this.$wire.$el)
                        && (!owner || owner === this.$wire.$id)
                        && (!panel || panel === this.$wire.panel)
                        && (conversation == null || String(conversation) === String(this.conversation));
                },
                closeChatWidgetOnEscape(event) {
                    const entry = this.$wire.widgetComponents[this.activeWidgetComponent];
                    if (!this.show || !entry?.modalAttributes.closeOnEscape || event.defaultPrevented) return;

                    const params = { id: this.activeWidgetComponent, closing: true };
                    const child = this.$refs[this.activeWidgetComponent]?.firstElementChild?.getAttribute('wire:id');
                    if (child) Livewire.find(child)?.$dispatchSelf('closingModalOnEscape', params);
                    if (params.closing) {
                        event.stopPropagation();
                        this.closeWidget();
                    }
                },
                closeDrawer() {
                    this.$wire.dispatch('closeChatDrawer', { force: true, widgetId: this.$wire.$id });
                },
                restoreRowFocus() {
                    const conversation = this.focusOnClose;
                    if (conversation == null) return;
                    this.focusOnClose = null;
                    const generation = this.generation;
                    this.$nextTick(() => {
                        if (this.generation !== generation || !this.$el.isConnected) return;
                        if (document.activeElement !== document.body && !this.$el.contains(document.activeElement)) return;
                        const key = CSS.escape('conversation-' + conversation);
                        const row = this.$wire.$el.querySelector('#' + key + ', [data-wc-row=' + key + ']');
                        row?.querySelector('[data-internal-chat-action]')?.focus({ preventScroll: true });
                    });
                },
                closeWidget(reset = true) {
                    if (!this.show) return;

                    const id = this.activeWidgetComponent;
                    const conversation = this.conversation;
                    this.focusOnClose = this.$el.contains(document.activeElement) ? conversation : null;
                    this.cancelPending();
                    this.show = false;
                    this.activeWidgetComponent = false;
                    this.conversation = null;
                    this.closeDrawer();
                    this.$wire.dispatch('chat-closed', { conversation });

                    // A late close must never clear a subsequent selection.
                    if (reset) this.$wire.destroyChatWidget(id);
                },
                setActiveWidgetComponent(id) {
                    const entry = this.$wire.widgetComponents[id];
                    if (!entry || id !== this.$wire.activeWirechatWidgetComponent || this.activeWidgetComponent === id) return;

                    // The server mounts exactly one chat. Its predecessor can no
                    // longer be selected as a back target, even during a switch.
                    if (this.show) this.closeDrawer();
                    this.cancelPending();
                    this.activeWidgetComponent = id;
                    this.conversation = entry.conversation;
                    this.focusOnClose = null;
                    this.show = true;

                    const generation = this.generation;
                    this.$nextTick(() => {
                        if (this.generation !== generation) return;
                        this.frame = requestAnimationFrame(() => {
                            if (this.generation !== generation || !this.$el.isConnected) return;
                            this.$refs[id]?.querySelector('[autofocus]')?.focus({ preventScroll: true });
                            this.$el.dispatchEvent(new CustomEvent('scroll-bottom', { bubbles: true }));
                        });
                    });
                },
            });
        </script>
    @endscript

    <div
        x-data="{ get chatIsOpen() { return $wire.selectedConversationId !== null } }"
        x-on:open-chat="
            if ($event.detail?.conversation != null) {
                $event.detail.arguments = { ...$event.detail.arguments, widgetId: $wire.$id };
            }
        "
     class="{{ trim('w-full h-full bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] flex overflow-hidden rounded-lg '.$this->getUiClass()) }}"
     @if($this->getUiStyles()) style="{{ $this->getUiStyles() }}" @endif>
      {{-- Container variants: the layout follows the width of the widget, not of the window. --}}
      <div :class="chatIsOpen && 'hidden @3xl:grid'" class="relative  w-full h-full  @3xl:w-[360px] @5xl:w-[400px] @7xl:w-[450px] shrink-0 overflow-y-auto  ">
          <livewire:wirechat.chats wire:key="widget-chat-list" :widget="true" :panel="$this->panel" :class="' @3xl:border-r border-zinc-200 dark:border-zinc-700  ' .$this->chatsClass" :styles="$this->chatsStyles" />
      </div>
      <main
           x-data="ChatWidget()"
           x-on:active-chat-widget-component-changed.camel.window="
                if ($event.target === window || $event.target === $wire.$el) setActiveWidgetComponent($event.detail?.id)
           "
           x-on:close-chat.window="if (accepts($event)) closeWidget()"
           x-on:keydown.escape="closeChatWidgetOnEscape($event)"
           tabindex="-1"
           class="w-full h-full min-h-full grid relative grow  focus:outline-hidden focus:border-none"
           :class="!chatIsOpen && 'hidden @3xl:grid'"
           style="contain:content;">
            <div
                x-cloak
                x-show="show" x-transition:enter="ease-out duration-100"
                x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="ease-in duration-100 " x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 -translate-x-full"
                class="absolute inset-0" id="chatwidget-container-{{ $this->getId() }}">
                @foreach($widgetComponents as $id => $component)
                    <div x-show="activeWidgetComponent === @js($id)"
                         x-ref="{{ $id }}"
                         wire:key="key-{{ $id }}"
                         class="h-full">

                        @livewire($component['name'], ['conversation' => $component['conversation'], 'widget' => true, 'panel' => $this->panel, 'class' => $this->chatClass, 'styles' => $this->chatStyles], key($id))
                    </div>
                @endforeach
            </div>
            {{-- In widget mode, the drawer lives at the shell level so it survives chat component refreshes. --}}
            <livewire:wirechat.chat.drawer :panel="$this->panel" :embedded="true" wire:key="widget-chat-drawer" />

            <div
                x-show="!show && !chatIsOpen"
                dusk="widget-empty-state"
                class="absolute inset-0 flex items-center justify-center px-4 text-center"
            >
                <div class="flex flex-col items-center gap-3">
                    <span class="grid size-16 place-items-center rounded-full bg-primary-500/10 text-primary-600 dark:text-primary-400">
                        <x-wirechat::icons.message-plus-circle class="size-7 dark:text-primary-400!" />
                    </span>
                    <h4 class="max-w-xs text-[15px] font-medium text-zinc-600 dark:text-zinc-300">@lang('wirechat::widgets.wirechat.messages.welcome')</h4>
                </div>

            </div>
      </main>
  </div>


</div>
