<x-wirechat::settings-page :title="__('wirechat::dates.title')" :title-id="'wc-title-'.$this->getId()"
    heading-dusk="settings-date-time-heading">
    <div class="wc-settings-body space-y-4">
        @foreach ([['date', $dates, $date, 'setDateFormat', $dateGlyphs], ['time', $times, $time, 'setTimeFormat', $timeGlyphs]] as [$kind, $examples, $chosen, $action, $glyphs])
            <div class="wc-settings-group" wire:key="format-{{ $kind }}">
                <div data-wc-setting="{{ $kind }}-format" tabindex="-1" class="wc-settings-row flex-wrap">
                    <span class="min-w-0 flex-1">
                        <span id="wc-{{ $this->getId() }}-{{ $kind }}-label">{{ __('wirechat::dates.'.$kind.'.label') }}</span>
                        <small id="wc-{{ $this->getId() }}-{{ $kind }}">{{ __('wirechat::dates.'.$kind.'.description') }}</small>
                    </span>
                    <div class="w-full">
                        <x-wirechat::dropdown match-trigger class="font-normal">
                            <x-slot name="trigger" class="w-full">
                                <x-wirechat::button variant="plain" dusk="settings-{{ $kind }}-format"
                                    wire:loading.attr="disabled" wire:target="{{ $action }}"
                                    aria-expanded="false" x-bind:aria-expanded="open.toString()" x-on:keydown.down.prevent="openChoices"
                                    aria-labelledby="wc-{{ $this->getId() }}-{{ $kind }}-label wc-{{ $this->getId() }}-{{ $kind }}-value"
                                    aria-describedby="wc-{{ $this->getId() }}-{{ $kind }}"
                                    class="wc-choice-trigger">
                                    <x-wirechat::glyph :name="$glyphs[$chosen][0]" class="{{ $glyphs[$chosen][1] }}" />
                                    <span id="wc-{{ $this->getId() }}-{{ $kind }}-value" class="min-w-0 flex-1">
                                        @if (in_array($chosen, ['auto', 'h24', 'h12'], true))
                                            {{ __('wirechat::dates.choices.'.$chosen) }} · {{ $examples[$chosen] }}
                                        @else
                                            {{ $examples[$chosen] }}
                                        @endif
                                    </span>
                                    <x-wirechat::icons.chevron-down-bold class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
                                </x-wirechat::button>
                            </x-slot>
                            <x-slot name="content">
                                <div role="radiogroup" aria-labelledby="wc-{{ $this->getId() }}-{{ $kind }}-label" x-on:keydown="moveChoice($event)">
                                    @foreach ($examples as $choice => $example)
                                        <x-wirechat::dropdown-item role="radio" aria-checked="{{ $chosen === $choice ? 'true' : 'false' }}"
                                            tabindex="{{ $chosen === $choice ? 0 : -1 }}" wire:key="{{ $kind }}-{{ $choice }}"
                                            wire:click="{{ $action }}('{{ $choice }}')" dusk="settings-{{ $kind }}-format-{{ $choice }}">
                                            <x-wirechat::glyph :name="$glyphs[$choice][0]" class="{{ $glyphs[$choice][1] }}" />
                                            <span class="min-w-0 flex-1">
                                                @if (in_array($choice, ['auto', 'h24', 'h12'], true))
                                                    {{ __('wirechat::dates.choices.'.$choice) }}
                                                    <small class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $example }}</small>
                                                @else
                                                    <span dir="auto">{{ $example }}</span>
                                                @endif
                                            </span>
                                            <x-wirechat::glyph name="check" @class(['text-wc-brand', 'invisible' => $chosen !== $choice]) />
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
