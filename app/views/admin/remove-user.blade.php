<div class="flex min-w-0 flex-col gap-4 text-sm">
    @if ($under)
        <div hidden x-data="wirechatBackStep('{{ $under[1] }}')" wire:key="{{ $under[0] }}"></div>
    @endif
    <div hidden x-data="wirechatBackStep('cancelRemoval')" wire:key="admin-removal-step"></div>
    @include('app::admin.loading', ['target' => 'cancelRemoval'])
    <x-wirechat::subject-header :title="$name">
        <x-slot:back>
            <x-wirechat::button size="sm" variant="subtle" icon="previous" class="-ms-2 px-2!" wire:click="cancelRemoval">{{ __('account::restrictions.back') }}</x-wirechat::button>
        </x-slot:back>
        <x-slot:picture>
            <x-wirechat::avatar :src="$avatar['src']" class="size-14" />
        </x-slot:picture>
    </x-wirechat::subject-header>

    <x-wirechat::card>
        <x-wirechat::facts>
            @foreach ($numbers as $label => $value)
                <x-wirechat::fact :label="$label" :icon="$factGlyphs[$label] ?? 'info'" :value="$value" />
            @endforeach
        </x-wirechat::facts>
    </x-wirechat::card>

    <form wire:submit="removeAccount" class="min-w-0">
        <x-wirechat::card :title="__('account::removal.title')" icon="trash" tone="danger">
            <x-wirechat::field :label="__('account::removal.variant')" :icon="$fieldGlyphs['variant'] ?? 'info'">
                <x-wirechat::select glyph="trash" :glyphs="$adminGlyphs" wire:model.live="variant">
                    @foreach ($variants as $value)
                        <option value="{{ $value }}">{{ __('account::removal.variants.'.$value) }}</option>
                    @endforeach
                </x-wirechat::select>
            </x-wirechat::field>
            <x-wirechat::notice tone="warning" icon="warning">{{ __('account::removal.happens.'.$this->variant) }}</x-wirechat::notice>

            @include('app::admin.field', ['name' => 'transferTo', 'label' => __('account::removal.transfer_to'), 'long' => false, 'inputType' => 'email'])

            @if (! $keepsData)
                @if ($full)
                    <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::removal.everything_goes') }}</p>
                @else
                    <x-wirechat::check :icon="$fieldGlyphs['delete_messages'] ?? 'send'" wire:model="deleteMessages">{{ __('account::removal.delete_messages') }}</x-wirechat::check>
                    <x-wirechat::check :icon="$fieldGlyphs['delete_files'] ?? 'file'" wire:model="deleteFiles">{{ __('account::removal.delete_files') }}</x-wirechat::check>
                @endif
            @endif

            <x-wirechat::check :icon="$fieldGlyphs['notifyOwner'] ?? 'bell'" wire:model="notifyOwner">{{ __('account::restrictions.notify') }}</x-wirechat::check>

            @include('app::admin.confirm')
            @include('app::admin.field', ['name' => 'confirmEmail', 'label' => __('account::removal.confirm_email'), 'long' => false])

            <x-wirechat::button type="submit" size="sm" variant="danger" icon="trash" class="self-start" wire:loading.attr="disabled"
                data-wc-danger wire:confirm="{{ __('account::removal.confirm') }}">{{ __('account::removal.title') }}</x-wirechat::button>
        </x-wirechat::card>
    </form>
</div>
