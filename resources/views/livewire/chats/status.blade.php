{{-- The viewer's own status, in the window of the settings. --}}
<x-wirechat::settings-page :title="__('wirechat::status.title')" :title-id="'wc-title-'.$this->getId()" heading-dusk="status-heading" :home="true">
    @include('wirechat::livewire.scripts')

    <div class="wc-settings-body space-y-4">
        <p class="px-3 text-sm text-zinc-600 dark:text-zinc-400">{{ __('wirechat::status.hint') }}</p>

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
            <div class="wc-settings-group grid grid-cols-1 gap-1 p-2 sm:grid-cols-2">
                @foreach ($presets as $key => $preset)
                    <x-wirechat::button variant="plain" wire:key="status-preset-{{ $key }}" wire:click="choosePreset('{{ $key }}')" dusk="status-preset-{{ $key }}"
                        class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg px-2 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-white dark:hover:bg-zinc-800">
                        <x-wirechat::glyph :name="$preset['glyph']" bare class="size-5 shrink-0 {{ $preset['colour'] }}" />
                        <span class="min-w-0 flex-1 truncate">{{ __('wirechat::status.presets.'.$key) }}</span>
                        <span aria-hidden="true">{{ $preset['emoji'] }}</span>
                    </x-wirechat::button>
                @endforeach
            </div>

            <form wire:submit="save" class="wc-settings-group flex flex-col gap-3 p-4" novalidate>
                <div class="flex items-end gap-2">
                    <x-wirechat::field :label="__('wirechat::status.emoji')">
                        <x-wirechat::input type="text" wire:model="emoji" maxlength="16" autocomplete="off" dusk="status-emoji" class="wc-input h-11 rounded-lg border border-zinc-300 bg-inherit px-3 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white w-16! text-center text-lg" />
                    </x-wirechat::field>
                    <div class="min-w-0 flex-1">
                        <x-wirechat::field :label="__('wirechat::status.text')">
                            <x-wirechat::input type="text" wire:model="text" maxlength="{{ $maxLength }}" autocomplete="off" dir="auto" dusk="status-text" class="wc-input h-11 rounded-lg border border-zinc-300 bg-inherit px-3 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white w-full" />
                        </x-wirechat::field>
                    </div>
                </div>
                @error('emoji') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
                @error('text') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror

                <x-wirechat::field :label="__('wirechat::status.expires')">
                    <x-wirechat::select wire:model.live="duration" dusk="status-duration" class="h-11 w-full rounded-lg border border-zinc-300 bg-white px-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-900 dark:text-white">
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

                <x-wirechat::button type="submit" variant="primary" icon="check" wire:loading.attr="disabled" wire:target="save" dusk="status-save">
                    {{ __('wirechat::status.save') }}
                </x-wirechat::button>
            </form>
        @else
            <p class="px-3 text-sm" role="status">{{ __('wirechat::status.not_allowed') }}</p>
        @endif
    </div>
</x-wirechat::settings-page>
