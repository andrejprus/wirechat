
{{-- The query container: the breakpoints below measure the widget including its border. --}}
<div class="@container relative h-full" data-wc-widget x-data="wirechatWidgetShell"
    @wc-panel-denied.window="onPanelDenied($event)">
    @include('wirechat::livewire.scripts')

    <x-wirechat::failure-notice />
    <template data-wc-denied="denied">
        <div x-data="wirechatFailure" role="alert" dusk="widget-denied" class="wc-error-widget wc-fade-in">
            <x-wirechat::error-state size="panel" icon="lock" :title="__('wirechat::errors.pages.403.title')" :text="__('wirechat::errors.pages.403.text')">
                <x-wirechat::button variant="plain" icon="reset" x-on:click="reload()" class="wc-error-action wc-gradient-neutral">{{ __('wirechat::errors.actions.reload') }}</x-wirechat::button>
            </x-wirechat::error-state>
        </div>
    </template>
    <template data-wc-denied="expired">
        <div x-data="wirechatFailure" role="alert" dusk="widget-denied" class="wc-error-widget wc-fade-in">
            <x-wirechat::error-state size="panel" icon="clock" :title="__('wirechat::errors.pages.401.title')" :text="__('wirechat::errors.pages.401.text')">
                <x-wirechat::button variant="plain" icon="reset" x-on:click="reload()" class="wc-error-action wc-error-action-primary wc-gradient">{{ __('wirechat::errors.actions.reload') }}</x-wirechat::button>
            </x-wirechat::error-state>
        </div>
    </template>

    <div
        x-on:open-chat="scopeChat($event, $wire.$id)"
        x-data="wirechatDropGuard" x-on:dragover="refuse($event)" x-on:drop="refuse($event)"
     class="{{ trim('w-full h-full bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] flex overflow-hidden rounded-lg '.$this->getUiClass()) }}"
     @if($this->getUiStyles()) style="{{ $this->getUiStyles() }}" @endif>
      {{-- Container variants: the layout follows the width of the widget, not of the window. --}}
      <div data-wc-chat-list-column :class="chatIsOpen && 'hidden @3xl:grid'" class="relative  w-full h-full  @3xl:w-[360px] @5xl:w-[400px] @7xl:w-[450px] shrink-0 overflow-y-auto  ">
          <livewire:wirechat.chats wire:key="widget-chat-list" :widget="true" :panel="$this->panel" :class="' @3xl:border-r border-zinc-200 dark:border-zinc-700  ' .$this->chatsClass" :styles="$this->chatsStyles" />
      </div>
      <div
           x-data="ChatWidget()"
           x-on:active-chat-widget-component-changed.camel.window="onWidgetChange($event)"
           x-on:close-chat.window="onWidgetClose($event)"
           x-on:keydown.escape="closeChatWidgetOnEscape($event)"
           tabindex="-1"
           class="w-full h-full min-h-full grid relative grow  focus:outline-hidden focus:border-none"
           :class="!chatIsOpen && 'hidden @3xl:grid'"
           style="contain:content;">
            <div hidden wire:ignore data-wc-pending="chat" class="pointer-events-none absolute inset-0 z-40">
                <x-wirechat::skeleton-cover shape="chat" class="h-full" />
            </div>
            <div
                x-cloak
                x-show="show" x-transition:enter="wc-enter"
                x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="wc-leave" x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 -translate-x-full"
                class="absolute inset-0" id="chatwidget-container-{{ $this->getId() }}">
                @foreach($widgetPanes as $id => $component)
                    <div x-show="activeWidgetComponent === @js($id) || closingComponent === @js($id)"
                         x-ref="{{ $id }}"
                         wire:key="key-{{ $id }}"
                         data-wc-pane="{{ $id }}"
                         class="relative z-[1] h-full">

                        @livewire($component['name'], ['conversation' => $component['conversation'], 'widget' => true, 'panel' => $this->panel, 'class' => $this->chatClass, 'styles' => $this->chatStyles], key($id.'-'.$component['name']))
                    </div>
                @endforeach
            </div>
            {{-- In widget mode, the drawer lives at the shell level so it survives chat component refreshes. --}}
            <livewire:wirechat.chat.drawer :panel="$this->panel" :embedded="true" wire:key="widget-chat-drawer" />

            <div
                x-show="!show && !chatIsOpen"
                dusk="widget-empty-state"
                data-wc-wallpaper
                class="absolute inset-0 flex items-center justify-center px-4 text-center"
            >
                @includeIf('wirechat::livewire.partials.account', ['panel' => $this->panel, 'widget' => true, 'spot' => 'pane', 'class' => 'wc-account-corner'])
                <div class="flex flex-col items-center gap-3">
                    <span class="grid size-16 place-items-center rounded-full bg-primary-500/10 text-primary-600 dark:text-primary-400">
                        <x-wirechat::icons.message-plus-circle class="size-7 dark:text-primary-400!" />
                    </span>
                    <p class="wc-welcome max-w-xs text-[15px] font-medium text-zinc-600 dark:text-zinc-300">@lang('wirechat::widgets.wirechat.messages.welcome')</p>
                </div>

            </div>
      </div>
  </div>


</div>
