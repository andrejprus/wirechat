{{-- The viewer's own status, in the window of the settings. Where there is room, what can be picked
     stands at the start and the form stays in view beside it. --}}
<x-wirechat::settings-page :title="__('wirechat::status.title')" :title-id="'wc-title-'.$this->getId()" heading-dusk="status-heading" :home="true" class="[--wc-settings-content-width:72rem]">
    @include('wirechat::livewire.scripts')

    <div class="wc-settings-body space-y-4" x-data="wirechatStatusWindow" x-on:wc-status-kept.window="toTop()">
        <p class="px-3 text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::status.hint') }}</p>

        <div @class(['grid grid-cols-1 items-start gap-4', '@3xl/wc-settings:grid-cols-2' => $allowed])>
        <div class="@container min-w-0 space-y-4">
        @if ($current)
            <div class="wc-settings-group flex flex-col gap-2 p-4" dusk="status-current" x-data x-on:wc-status-ended="$wire.$refresh()">
                <x-wirechat::user-status :status="$current" class="text-base text-zinc-900! dark:text-white!" />
                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $currentUntil ? __('wirechat::status.until', ['time' => $currentUntil]) : __('wirechat::status.durations.never') }}
                </p>
                <x-wirechat::button variant="secondary" icon="trash" wire:click="clear" wire:loading.attr="disabled" wire:target="clear" dusk="status-clear">
                    {{ __('wirechat::status.clear') }}
                </x-wirechat::button>
            </div>
        @endif

        @if ($allowed)
            @if ($own !== [])
                <section class="space-y-1" dusk="status-own">
                    <div class="flex min-h-9 items-center justify-between gap-2 px-3">
                        <h3 class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">{{ __('wirechat::status.own') }}</h3>
                    </div>
                    <ul class="wc-settings-group grid grid-cols-1 gap-1 p-2 @lg:grid-cols-2">
                        @foreach ($own as $choice)
                            <li class="flex min-w-0 items-center gap-1" wire:key="status-choice-{{ $choice['id'] }}">
                                <x-wirechat::button variant="plain" wire:click="useChoice({{ $choice['id'] }})" x-on:click="showForm()" dusk="status-choice-{{ $choice['id'] }}"
                                    class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg px-2 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
                                    <span class="w-5 shrink-0 text-center" aria-hidden="true">
                                        @if (filled($choice['emoji']))
                                            {{ $choice['emoji'] }}
                                        @else
                                            <x-wirechat::glyph name="chat" bare class="size-5 text-zinc-500 dark:text-zinc-400" />
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1 truncate" dir="auto">{{ $choice['text'] }}</span>
                                </x-wirechat::button>
                                <x-wirechat::header-button class="size-11! shrink-0" wire:click="removeChoice({{ $choice['id'] }})" data-wc-danger
                                    wire:confirm="{{ __('wirechat::status.remove_confirm', ['name' => $choice['text']]) }}" wire:loading.attr="disabled"
                                    aria-label="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" title="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" dusk="status-choice-remove-{{ $choice['id'] }}">
                                    <x-wirechat::glyph name="trash" bare class="size-5 text-red-600 dark:text-red-400" />
                                </x-wirechat::header-button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($recent !== [])
                <section class="space-y-1" dusk="status-recent">
                    <div class="flex min-h-9 items-center justify-between gap-2 px-3">
                        <h3 class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">{{ __('wirechat::status.recent') }}</h3>
                        <x-wirechat::button icon="broom" variant="link" wire:click="clearRecent" wire:confirm="{{ __('wirechat::status.clear_recent_confirm') }}" data-wc-danger dusk="status-recent-clear">
                            {{ __('wirechat::status.clear_recent') }}
                        </x-wirechat::button>
                    </div>
                    <ul class="wc-settings-group grid grid-cols-1 gap-1 p-2 @lg:grid-cols-2">
                        @foreach ($recent as $choice)
                            <li class="flex min-w-0 items-center gap-1" wire:key="status-choice-{{ $choice['id'] }}">
                                <x-wirechat::button variant="plain" wire:click="useChoice({{ $choice['id'] }})" x-on:click="showForm()" dusk="status-choice-{{ $choice['id'] }}"
                                    class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg px-2 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
                                    <span class="w-5 shrink-0 text-center" aria-hidden="true">
                                        @if (filled($choice['emoji']))
                                            {{ $choice['emoji'] }}
                                        @else
                                            <x-wirechat::glyph name="chat" bare class="size-5 text-zinc-500 dark:text-zinc-400" />
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1 truncate" dir="auto">{{ $choice['text'] }}</span>
                                </x-wirechat::button>
                                <x-wirechat::header-button class="size-11! shrink-0" wire:click="removeChoice({{ $choice['id'] }})" data-wc-danger
                                    wire:confirm="{{ __('wirechat::status.remove_confirm', ['name' => $choice['text']]) }}" wire:loading.attr="disabled"
                                    aria-label="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" title="{{ __('wirechat::status.remove', ['name' => $choice['text']]) }}" dusk="status-choice-remove-{{ $choice['id'] }}">
                                    <x-wirechat::glyph name="trash" bare class="size-5 text-red-600 dark:text-red-400" />
                                </x-wirechat::header-button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($presets !== [])
                <ul class="wc-settings-group grid grid-cols-1 gap-1 p-2 @lg:grid-cols-2">
                    @foreach ($presets as $key => $preset)
                        <li class="flex min-w-0 items-center gap-1" wire:key="status-preset-{{ $key }}">
                            <x-wirechat::button variant="plain" wire:click="choosePreset('{{ $key }}')" x-on:click="showForm()" dusk="status-preset-{{ $key }}"
                                class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg px-2 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
                                <x-wirechat::glyph :name="$preset['glyph']" bare class="size-5 shrink-0 {{ $preset['colour'] }}" />
                                <span class="min-w-0 flex-1 truncate">{{ __('wirechat::status.presets.'.$key) }}</span>
                                <span aria-hidden="true">{{ $preset['emoji'] }}</span>
                            </x-wirechat::button>
                            <x-wirechat::header-button class="size-11! shrink-0" wire:click="removePreset('{{ $key }}')" data-wc-danger
                                wire:confirm="{{ __('wirechat::status.remove_confirm', ['name' => __('wirechat::status.presets.'.$key)]) }}" wire:loading.attr="disabled"
                                aria-label="{{ __('wirechat::status.remove', ['name' => __('wirechat::status.presets.'.$key)]) }}" title="{{ __('wirechat::status.remove', ['name' => __('wirechat::status.presets.'.$key)]) }}" dusk="status-preset-remove-{{ $key }}">
                                <x-wirechat::glyph name="trash" bare class="size-5 text-zinc-500 dark:text-zinc-400" />
                            </x-wirechat::header-button>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($removedPresets)
                <x-wirechat::button variant="link" wire:click="restorePresets" icon="reset" dusk="status-presets-restore">
                    {{ __('wirechat::status.restore') }}
                </x-wirechat::button>
            @endif

        @else
            <p class="px-3 text-sm" role="status">{{ __('wirechat::status.not_allowed') }}</p>
        @endif
        </div>

        @if ($allowed)
            <form wire:submit="save" x-ref="form" class="wc-settings-group flex min-w-0 flex-col gap-3 p-4 @3xl/wc-settings:sticky @3xl/wc-settings:top-0" novalidate>
                <div class="flex flex-col gap-2" x-data="wirechatStatusEmoji" x-on:click.outside="emojiOpen = false" x-on:keydown.escape="escapeEmoji($event)">
                    <div class="flex items-end gap-2" x-ref="span">
                        <div class="flex shrink-0 flex-col gap-1.5">
                            <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300" aria-hidden="true">{{ __('wirechat::status.emoji') }}</span>
                            <div class="flex items-center gap-1">
                                <x-wirechat::button variant="plain" x-ref="trigger" x-on:click="toggleEmoji()" x-on:paste.prevent="pasteEmoji($event)"
                                    aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="emojiOpen.toString()" dusk="status-emoji"
                                    aria-label="{{ __('wirechat::status.choose_emoji') }}" title="{{ __('wirechat::status.choose_emoji') }}"
                                    class="grid size-11 cursor-pointer place-items-center rounded-lg border border-zinc-300 text-xl outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:hover:bg-zinc-800">
                                    <span x-show="$wire.emoji" x-text="$wire.emoji" aria-hidden="true"></span>
                                    <span x-show="!$wire.emoji"><x-wirechat::glyph name="smile" bare class="size-5 text-amber-600 dark:text-amber-400" /></span>
                                </x-wirechat::button>
                                <x-wirechat::header-button class="size-11! shrink-0" x-cloak x-show="$wire.emoji" x-on:click="clearEmoji()" dusk="status-emoji-clear"
                                    aria-label="{{ __('wirechat::status.clear_emoji') }}" title="{{ __('wirechat::status.clear_emoji') }}">
                                    <x-wirechat::glyph name="x" bare class="size-5" />
                                </x-wirechat::header-button>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <x-wirechat::field :label="__('wirechat::status.text')">
                                <x-wirechat::input type="text" wire:model="text" maxlength="{{ $maxLength }}" autocomplete="off" dir="auto" dusk="status-text" class="wc-input h-11 rounded-lg border border-zinc-300 bg-inherit px-3 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white w-full" />
                            </x-wirechat::field>
                        </div>
                    </div>
                    {{-- In the top layer, so that no window or group cuts it off. --}}
                    <div wire:ignore popover="manual" x-ref="panel" x-effect="showPanel(emojiOpen)" role="group" aria-label="{{ __('wirechat::status.choose_emoji') }}"
                        class="wc-emoji-panel fixed inset-auto m-0 overflow-hidden rounded-xl border border-zinc-200 bg-[var(--wc-light-primary)] p-0 text-zinc-900 wc-shadow-raised [&:popover-open]:flex dark:border-zinc-700 dark:bg-[var(--wc-dark-primary)] dark:text-white">
                        @include('wirechat::livewire.chat.partials.emoji-catalog', ['pickerDusk' => 'status-emoji-picker'])
                    </div>
                </div>
                @error('emoji') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @error('text') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                <x-wirechat::field :label="__('wirechat::status.expires')">
                    <x-wirechat::select glyph="clock" :glyphs="$durationGlyphs" wire:model.live="duration" dusk="status-duration">
                        @foreach ($durations as $choice)
                            <option value="{{ $choice }}">{{ __('wirechat::status.durations.'.$choice) }}</option>
                        @endforeach
                    </x-wirechat::select>
                </x-wirechat::field>
                @error('duration') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                @if ($this->duration === 'custom')
                    <x-wirechat::field :label="__('wirechat::status.custom', ['zone' => $zone])" wire:key="status-until">
                        <x-wirechat::input type="datetime-local" wire:model="until" min="{{ $earliest }}" dusk="status-until" class="wc-input h-11 rounded-lg border border-zinc-300 bg-inherit px-3 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white w-full" />
                    </x-wirechat::field>
                    @error('until') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @endif

                <x-wirechat::button variant="secondary" icon="star" wire:click="keepChoice" wire:loading.attr="disabled" wire:target="keepChoice" dusk="status-keep">
                    {{ __('wirechat::status.keep') }}
                </x-wirechat::button>

                <x-wirechat::button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save" dusk="status-save">
                    {{ __('wirechat::status.save') }}
                </x-wirechat::button>
            </form>
        @endif
        </div>
    </div>
</x-wirechat::settings-page>
