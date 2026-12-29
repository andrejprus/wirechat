<div class="flex min-w-0 flex-col gap-3 text-sm">
    @include('app::admin.templates', ['method' => 'useTemplate'])
    @include('app::admin.field', ['name' => 'answer', 'label' => __('account::restrictions.answer'), 'long' => true])
    <div class="grid gap-3 @lg:grid-cols-2">
        @include('app::admin.field', ['name' => 'newEnd', 'label' => __('account::restrictions.new_end'), 'long' => false, 'inputType' => 'date'])
        <x-wirechat::field :label="__('account::appeals.new_type')" :icon="$fieldGlyphs['restriction_type'] ?? 'info'">
            <x-wirechat::select glyph="ban" :glyphs="$adminGlyphs" wire:model="newType">
                <option value=""></option>
                @foreach ($types as $type)
                    <option value="{{ $type }}">{{ __('account::restrictions.types.'.$type) }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::field>
    </div>
    @error('newType') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
    <div class="wc-bar">
        <x-wirechat::button size="sm" :icon="$adminGlyphs['upheld'][0] ?? 'shield'" wire:click="decide('upheld')" wire:loading.attr="disabled">{{ __('account::restrictions.uphold') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="clock" wire:click="decide('shortened')" wire:loading.attr="disabled">{{ __('account::restrictions.shorten') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="reset" wire:click="decide('replaced')" wire:loading.attr="disabled">{{ __('account::appeals.replace') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="unlock" wire:click="decide('revoked')" wire:loading.attr="disabled">{{ __('account::restrictions.lift') }}</x-wirechat::button>
    </div>
</div>
