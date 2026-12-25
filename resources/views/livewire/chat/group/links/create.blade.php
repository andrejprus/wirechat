@php
    use Wirechat\Wirechat\Enums\InviteExpiryPreset;
    use Wirechat\Wirechat\Enums\InviteUsagePreset;

    $expirySliderOptions = [];

    foreach (InviteExpiryPreset::cases() as $preset) {
        $expirySliderOptions[$preset->value] = __('wirechat::chat.group.invite_link.create.options.expiry.'.$preset->value);
    }

    $expirySliderKeys = array_keys($expirySliderOptions);
    $expirySliderIndex = array_search($expiryPreset, $expirySliderKeys, true);

    $usageSliderOptions = [];

    foreach (InviteUsagePreset::cases() as $preset) {
        $usageSliderOptions[$preset->value] = $preset === InviteUsagePreset::UNLIMITED
            ? __('wirechat::chat.group.invite_link.create.options.usage.unlimited')
            : $preset->value;
    }

    $usageSliderKeys = array_map('strval', array_keys($usageSliderOptions));
    $usageSliderIndex = array_search((string) $usagePreset, $usageSliderKeys, true);
@endphp

<div class=" max-w-xl rounded-xl border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-6 text-zinc-900 shadow-xl dark:text-white">
    <div class="flex items-center justify-between gap-4">
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.close') }}" x-on:click="$dispatch('closeWirechatModal')" class="rounded-full p-2 text-zinc-500 transition hover:bg-[var(--wc-light-secondary)] dark:hover:bg-[var(--wc-dark-secondary)]">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-6 w-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <h3 data-wc-dialog-title id="wc-title-{{ $this->getId() }}" class="text-lg font-semibold">{{ __('wirechat::chat.group.invite_link.create.heading.label') }}</h3>
        <span class="w-10"></span>
    </div>

    <div class="mt-6 space-y-6">
        <div>
            <input type="text" aria-label="{{ __('wirechat::chat.accessibility.link_name') }}" wire:model.live="name" maxlength="120" placeholder="{{ __('wirechat::chat.group.invite_link.create.inputs.name.placeholder') }}"
                class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-[var(--wc-light-primary)] px-4 py-3 text-base dark:border-[var(--wc-dark-border)] dark:bg-[var(--wc-dark-primary)]">
            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.inputs.name.helper_text') }}</p>
            @error('name')
                <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="w-full">
            <p class="text-base font-normal  text-zinc-500 dark:text-zinc-400">
                {{ __('wirechat::chat.group.invite_link.create.sections.expiry.label') }}</p>

            <div class="mt-3 flex w-full flex-col items-center">
                <div class="w-full">
                    <input
                        wire:key="expiry-slider"
                        aria-label="{{ __('wirechat::chat.group.invite_link.create.sections.expiry.label') }}"
                        type="range"
                        min="0"
                        max="{{ count($expirySliderKeys) - 1 }}"
                        step="1"
                        value="{{ $expirySliderIndex === false ? count($expirySliderKeys) - 1 : $expirySliderIndex }}"
                        x-data="{ keys: @js(array_values($expirySliderKeys)) }"
                        {{-- The property, not the attribute, moves a thumb the user has already dragged. --}}
                        x-effect="const index = keys.indexOf(String($wire.expiryPreset)); $el.value = index < 0 ? keys.length - 1 : index"
                        x-on:change="$wire.set('expiryPreset', keys[$el.value] ?? 'never')"
                        class="wc-range-zinc mx-auto w-full"
                    />
                </div>

                <div class="relative mt-2 h-9 w-full text-xs">
                    @foreach ($expirySliderOptions as $key => $label)
                        <button type="button" wire:click="$set('expiryPreset', @js($key))"
                            @class(['absolute top-0 flex flex-col gap-1 transition cursor-pointer', 'items-start' => $loop->first, 'items-center' => ! $loop->first, 'font-medium text-[var(--wc-brand-primary)]' => $expiryPreset === $key, 'text-zinc-600 dark:text-zinc-300' => $expiryPreset !== $key])
                            style="left: calc(0.5rem + (100% - 1rem) * {{ $loop->index / ($loop->count - 1) }}); transform: translateX({{ $loop->first ? '-0.125rem' : '-50%' }});">
                            <span class="leading-4 text-zinc-400 dark:text-zinc-500">|</span>
                            @if ($key === InviteExpiryPreset::NEVER->value) <x-wirechat::icons.infinite class="size-3" /><span class="sr-only">{{ $label }}</span> @else {{ $label }} @endif
                        </button>
                    @endforeach
                </div>
            </div>
            @error('expiryPreset')
                <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- Usage Presets --}}
        <div>
            <p class="text-base font-normal  text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.sections.usage.label') }}</p>
            <div class="mt-3 flex w-full flex-col items-center">
                <div class=" w-full">
                    <input
                        wire:key="usage-slider"
                        aria-label="{{ __('wirechat::chat.group.invite_link.create.sections.usage.label') }}"
                        type="range"
                        min="0"
                        max="{{ count($usageSliderKeys) - 1 }}"
                        step="1"
                        value="{{ $usageSliderIndex === false ? count($usageSliderKeys) - 1 : $usageSliderIndex }}"
                        x-data="{ keys: @js(array_values($usageSliderKeys)) }"
                        {{-- The property, not the attribute, moves a thumb the user has already dragged. --}}
                        x-effect="const index = keys.indexOf(String($wire.usagePreset)); $el.value = index < 0 ? keys.length - 1 : index"
                        x-on:change="$wire.set('usagePreset', keys[$el.value] ?? 'unlimited')"
                        class="wc-range-zinc mx-auto w-full"
                    />
                </div>

                <div class="relative mt-2 h-9 w-full text-xs">
                    @foreach ($usageSliderOptions as $key => $label)
                        <button type="button" wire:click="$set('usagePreset', @js((string) $key))"
                            @class(['absolute top-0 flex flex-col gap-1 transition cursor-pointer', 'items-start' => $loop->first, 'items-center' => ! $loop->first, 'font-medium text-[var(--wc-brand-primary)]' => (string) $usagePreset === (string) $key, 'text-zinc-600 dark:text-zinc-300' => (string) $usagePreset !== (string) $key])
                            style="left: calc(0.5rem + (100% - 1rem) * {{ $loop->index / ($loop->count - 1) }}); transform: translateX({{ $loop->first ? '-0.125rem' : '-50%' }});">
                            <span class="leading-4 text-zinc-400 dark:text-zinc-500">|</span>
                            @if ($key === InviteUsagePreset::UNLIMITED->value) <x-wirechat::icons.infinite class="size-3" /><span class="sr-only">{{ $label }}</span> @else {{ $label }} @endif
                        </button>
                    @endforeach
                </div>
            </div>
            @error('usagePreset')
                <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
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
            {{ __('wirechat::chat.group.invite_link.create.actions.create.label') }}
        </x-wirechat::button>
      
    </div>
</div>
