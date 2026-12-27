<div class=" max-w-xl rounded-xl border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-6 text-zinc-900 shadow-xl dark:text-white">
    @include('wirechat::livewire.scripts')
    <div class="flex items-center justify-between gap-4">
        <x-wirechat::button variant="plain" aria-label="{{ __('wirechat::chat.accessibility.close') }}" x-on:click="Livewire.dispatch('closeWirechatModal')" class="rounded-full p-2 text-zinc-500 transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)]">
            <x-wirechat::glyph name="x" bare class="h-6 w-6" stroke="1.8" />
        </x-wirechat::button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-lg font-semibold">{{ __('wirechat::chat.group.invite_link.create.heading.label') }}</h3>
        <span class="w-10"></span>
    </div>

    <div class="mt-6 space-y-6">
        <div>
            <x-wirechat::input type="text" aria-label="{{ __('wirechat::chat.accessibility.link_name') }}" wire:model="name" maxlength="120" placeholder="{{ __('wirechat::chat.group.invite_link.create.inputs.name.placeholder') }}"
                class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-[var(--wc-light-primary)] px-4 py-3 text-base dark:border-[var(--wc-dark-border)] dark:bg-[var(--wc-dark-primary)]" />
            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.inputs.name.helper_text') }}</p>
            @error('name')
                <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        <div class="w-full">
            <p class="text-base font-normal  text-zinc-500 dark:text-zinc-400">
                {{ __('wirechat::chat.group.invite_link.create.sections.expiry.label') }}</p>

            <div class="mt-3 flex w-full flex-col items-center">
                <div class="w-full">
                    {{-- syncPreset sets the property, not the attribute: it moves a thumb the user has already dragged. --}}
                    <x-wirechat::input
                        wire:key="expiry-slider"
                        aria-label="{{ __('wirechat::chat.group.invite_link.create.sections.expiry.label') }}"
                        type="range"
                        min="0"
                        max="{{ count($expirySliderKeys) - 1 }}"
                        step="1"
                        value="{{ $expirySliderIndex === false ? count($expirySliderKeys) - 1 : $expirySliderIndex }}"
                        x-data="wirechatPreset(JSON.parse($el.dataset.keys))"
                        data-keys="{{ json_encode(array_values($expirySliderKeys)) }}"
                        x-effect="syncPreset($el, $wire.expiryPreset)"
                        x-on:change="$wire.set('expiryPreset', keys[$el.value] ?? 'never')"
                        class="wc-range-zinc mx-auto w-full"
                    />
                </div>

                <div class="relative mt-2 h-9 w-full text-xs">
                    @foreach ($expirySliderOptions as $key => $label)
                        <x-wirechat::button variant="plain" wire:click="$set('expiryPreset', '{{ $key }}')"
                            @class(['absolute top-0 flex flex-col gap-1 transition cursor-pointer', 'items-start' => $loop->first, 'items-center' => ! $loop->first, 'font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)]' => $expiryPreset === $key, 'text-zinc-600 dark:text-zinc-300' => $expiryPreset !== $key])
                            style="left: calc(0.5rem + (100% - 1rem) * {{ $loop->index / ($loop->count - 1) }}); transform: translateX({{ $loop->first ? '-0.125rem' : '-50%' }});">
                            <span class="leading-4 text-zinc-500 dark:text-zinc-400">|</span>
                            @if ($key === $neverExpiryKey) <x-wirechat::icons.infinite class="size-3" /><span class="sr-only">{{ $label }}</span> @else {{ $label }} @endif
                        </x-wirechat::button>
                    @endforeach
                </div>
            </div>
            @error('expiryPreset')
                <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        {{-- Usage Presets --}}
        <div>
            <p class="text-base font-normal  text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.sections.usage.label') }}</p>
            <div class="mt-3 flex w-full flex-col items-center">
                <div class=" w-full">
                    {{-- syncPreset sets the property, not the attribute: it moves a thumb the user has already dragged. --}}
                    <x-wirechat::input
                        wire:key="usage-slider"
                        aria-label="{{ __('wirechat::chat.group.invite_link.create.sections.usage.label') }}"
                        type="range"
                        min="0"
                        max="{{ count($usageSliderKeys) - 1 }}"
                        step="1"
                        value="{{ $usageSliderIndex === false ? count($usageSliderKeys) - 1 : $usageSliderIndex }}"
                        x-data="wirechatPreset(JSON.parse($el.dataset.keys))"
                        data-keys="{{ json_encode(array_values($usageSliderKeys)) }}"
                        x-effect="syncPreset($el, $wire.usagePreset)"
                        x-on:change="$wire.set('usagePreset', keys[$el.value] ?? 'unlimited')"
                        class="wc-range-zinc mx-auto w-full"
                    />
                </div>

                <div class="relative mt-2 h-9 w-full text-xs">
                    @foreach ($usageSliderOptions as $key => $label)
                        <x-wirechat::button variant="plain" wire:click="$set('usagePreset', '{{ $key }}')"
                            @class(['absolute top-0 flex flex-col gap-1 transition cursor-pointer', 'items-start' => $loop->first, 'items-center' => ! $loop->first, 'font-medium text-[var(--primary-600)] dark:text-[var(--primary-400)]' => (string) $usagePreset === (string) $key, 'text-zinc-600 dark:text-zinc-300' => (string) $usagePreset !== (string) $key])
                            style="left: calc(0.5rem + (100% - 1rem) * {{ $loop->index / ($loop->count - 1) }}); transform: translateX({{ $loop->first ? '-0.125rem' : '-50%' }});">
                            <span class="leading-4 text-zinc-500 dark:text-zinc-400">|</span>
                            @if ($key === $unlimitedUsageKey) <x-wirechat::icons.infinite class="size-3" /><span class="sr-only">{{ $label }}</span> @else {{ $label }} @endif
                        </x-wirechat::button>
                    @endforeach
                </div>
            </div>
            @error('usagePreset')
                <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        <div class="rounded-xl bg-[var(--wc-light-secondary)] px-4 py-3 text-sm text-zinc-600 dark:bg-[var(--wc-dark-secondary)] dark:text-zinc-300">
            {{ __('wirechat::chat.group.invite_link.create.labels.approval_notice') }}
        </div>

        <x-wirechat::button
            variant="primary"
            class="w-full"
            wire:click="createLink"
            wire:loading.attr="disabled">
            <x-wirechat::glyph name="plus" />
            {{ __('wirechat::chat.group.invite_link.create.actions.create.label') }}
        </x-wirechat::button>
      
    </div>
</div>
