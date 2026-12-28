<x-wirechat::settings-page :title="__('wirechat::chats.settings.chat_list.heading')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-chat-list-heading">

    <div class="wc-settings-body space-y-4" x-data="wirechatAutoArchive"
        data-wc-draft-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}">
        @foreach ($choices as $key => $choice)
            <div class="wc-settings-group" wire:key="chat-list-{{ $key }}">
                <div data-wc-setting="{{ $key }}" tabindex="-1" class="wc-settings-row flex-wrap">
                    <span class="min-w-0 flex-1">
                        <span id="wc-{{ $this->getId() }}-{{ $key }}-label">{{ __('wirechat::chats.settings.chat_list.'.$key.'.label') }}</span>
                        <small id="wc-{{ $this->getId() }}-{{ $key }}">{{ __('wirechat::chats.settings.chat_list.'.$key.'.description') }}</small>
                    </span>
                    <div class="w-full">
                        <x-wirechat::dropdown match-trigger class="font-normal">
                            <x-slot name="trigger" class="w-full">
                                <x-wirechat::button variant="plain" dusk="settings-chat-list-{{ $key }}"
                                    wire:loading.attr="disabled" wire:target="{{ $choice['method'] }}"
                                    aria-expanded="false" x-bind:aria-expanded="open.toString()" x-on:keydown.down.prevent="openChoices"
                                    aria-labelledby="wc-{{ $this->getId() }}-{{ $key }}-label wc-{{ $this->getId() }}-{{ $key }}-value"
                                    aria-describedby="wc-{{ $this->getId() }}-{{ $key }}"
                                    class="wc-choice-trigger">
                                    <x-wirechat::glyph :name="$choice['glyphs'][$choice['value']][0]" class="{{ $choice['glyphs'][$choice['value']][1] }}" />
                                    <span id="wc-{{ $this->getId() }}-{{ $key }}-value" class="min-w-0 flex-1">{{ __('wirechat::chats.settings.chat_list.'.$key.'.'.$choice['value']) }}</span>
                                    <x-wirechat::icons.chevron-down-bold class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                                </x-wirechat::button>
                            </x-slot>
                            <x-slot name="content">
                                <div role="radiogroup" aria-labelledby="wc-{{ $this->getId() }}-{{ $key }}-label" x-on:keydown="moveChoice($event)">
                                    @foreach ($choice['options'] as $option)
                                        <x-wirechat::dropdown-item role="radio" aria-checked="{{ $choice['value'] === $option ? 'true' : 'false' }}"
                                            tabindex="{{ $choice['value'] === $option ? 0 : -1 }}" wire:key="{{ $key }}-{{ $option }}"
                                            :wire:click="$choice['action'] === null ? $choice['method'].'(\''.$option.'\')' : null"
                                            :x-on:click="$choice['action'] === null ? null : $choice['action'].'($el.dataset.wcChoice)'"
                                            data-wc-choice="{{ $option }}" dusk="settings-chat-list-{{ $key }}-{{ $option }}">
                                            <x-wirechat::glyph :name="$choice['glyphs'][$option][0]" class="{{ $choice['glyphs'][$option][1] }}" />
                                            <span class="min-w-0 flex-1">{{ __('wirechat::chats.settings.chat_list.'.$key.'.'.$option) }}</span>
                                            <x-wirechat::glyph name="check" @class(['text-wc-brand', 'invisible' => $choice['value'] !== $option]) />
                                        </x-wirechat::dropdown-item>
                                    @endforeach
                                </div>
                            </x-slot>
                        </x-wirechat::dropdown>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</x-wirechat::settings-page>
