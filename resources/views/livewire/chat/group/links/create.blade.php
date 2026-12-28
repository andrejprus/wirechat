<div class=" max-w-xl rounded-xl border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-6 text-zinc-900 shadow-xl dark:text-white">
    @include('wirechat::livewire.scripts')
    <x-wirechat::modal-header :title="__('wirechat::chat.group.invite_link.create.heading.label')" :title-id="'wc-title-'.$this->getId()" />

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

            <x-wirechat::preset-slider model="expiryPreset" key="expiry-slider" :label="__('wirechat::chat.group.invite_link.create.sections.expiry.label')"
                :keys="$expirySliderKeys" :options="$expirySliderOptions" :index="$expirySliderIndex" :selected="$expiryPreset" :fallback="$neverExpiryKey" />
            @error('expiryPreset')
                <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        {{-- Usage Presets --}}
        <div>
            <p class="text-base font-normal  text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.sections.usage.label') }}</p>
            <x-wirechat::preset-slider model="usagePreset" key="usage-slider" :label="__('wirechat::chat.group.invite_link.create.sections.usage.label')"
                :keys="$usageSliderKeys" :options="$usageSliderOptions" :index="$usageSliderIndex" :selected="$usagePreset" :fallback="$unlimitedUsageKey" />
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
            wire:loading.attr="disabled" icon="plus">
            {{ __('wirechat::chat.group.invite_link.create.actions.create.label') }}
        </x-wirechat::button>
      
    </div>
</div>
