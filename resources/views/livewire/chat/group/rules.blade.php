<x-wirechat::settings-page :title="__('wirechat::group_rules.title')" :title-id="'wc-title-'.$this->getId()" close="closeChatDrawer">
    <div class="wc-settings-body">
        <div class="wc-settings-group flex flex-col gap-3 p-4">
            @if ($canManage)
                <x-wirechat::label for="{{ $this->getId() }}-rules">{{ __('wirechat::group_rules.hint') }}</x-wirechat::label>
                <x-wirechat::textarea id="{{ $this->getId() }}-rules" wire:model="text" rows="16" maxlength="{{ $maxLength }}" dusk="rules_field"
                    placeholder="{{ __('wirechat::group_rules.placeholder') }}"
                    class="wc-textarea w-full rounded-lg border border-zinc-200 bg-inherit p-2 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white"></x-wirechat::textarea>

                @error('text')
                    <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
                @enderror
            @elseif ($segments === [])
                <x-wirechat::empty-state icon="list" :title="__('wirechat::group_rules.empty')" />
            @else
                <x-wirechat::group-rules :segments="$segments" />
            @endif

            @if ($pageUrl)
                <x-wirechat::link :href="$pageUrl" target="_blank" rel="noopener" dusk="rules_page" icon="link" class="inline-flex items-center gap-1 text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('wirechat::group_rules.open_page') }}</x-wirechat::link>
            @endif
        </div>
    </div>

    @if ($canManage)
        <x-wirechat::settings-footer class="flex justify-end">
            <x-wirechat::button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" dusk="save_rules" icon="check">
                {{ __('wirechat::group_rules.save') }}
            </x-wirechat::button>
        </x-wirechat::settings-footer>
    @endif
</x-wirechat::settings-page>
