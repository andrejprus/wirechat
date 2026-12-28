<div class="min-h-screen w-full bg-[var(--wc-light-primary)] text-gray-900 dark:bg-[var(--wc-dark-primary)] dark:text-white">
    <x-wirechat::drawer-header :title="__('wirechat::group_rules.title')" :title-id="'wc-title-'.$this->getId()" />

    <section class="flex flex-col gap-3 px-4 pb-4">
        @if ($canManage)
            <x-wirechat::label for="{{ $this->getId() }}-rules">{{ __('wirechat::group_rules.hint') }}</x-wirechat::label>
            <x-wirechat::textarea id="{{ $this->getId() }}-rules" wire:model="text" rows="12" maxlength="{{ $maxLength }}" dusk="rules_field"
                placeholder="{{ __('wirechat::group_rules.placeholder') }}"
                class="wc-textarea w-full rounded-lg border border-zinc-200 bg-inherit p-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white"></x-wirechat::textarea>

            @error('text')
                <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
            @enderror

            <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="self-end" dusk="save_rules" icon="check">
                {{ __('wirechat::group_rules.save') }}
            </x-wirechat::button>
        @elseif ($segments === [])
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::group_rules.empty') }}</p>
        @else
            <x-wirechat::group-rules :segments="$segments" />
        @endif

        @if ($pageUrl)
            <x-wirechat::link :href="$pageUrl" target="_blank" rel="noopener" dusk="rules_page" icon="link" class="inline-flex items-center gap-1 text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('wirechat::group_rules.open_page') }}</x-wirechat::link>
        @endif
    </section>
</div>
