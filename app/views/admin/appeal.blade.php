<div class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 text-sm dark:border-zinc-700">
    @include('app::admin.templates', ['method' => 'useTemplate'])
    @include('app::admin.field', ['name' => 'answer', 'label' => __('account::restrictions.answer'), 'long' => true])
    @include('app::admin.field', ['name' => 'newEnd', 'label' => __('account::restrictions.new_end'), 'long' => false, 'inputType' => 'date'])
    <x-wirechat::label class="flex flex-col gap-1">
        {{ __('account::appeals.new_type') }}
        <x-wirechat::select wire:model="newType" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <option value=""></option>
            @foreach ($types as $type)
                <option value="{{ $type }}">{{ __('account::restrictions.types.'.$type) }}</option>
            @endforeach
        </x-wirechat::select>
    </x-wirechat::label>
    @error('newType') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
    <div class="flex flex-wrap gap-2">
        <x-wirechat::button size="sm" icon="check" wire:click="decide('upheld')" wire:loading.attr="disabled">{{ __('account::restrictions.uphold') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="clock" wire:click="decide('shortened')" wire:loading.attr="disabled">{{ __('account::restrictions.shorten') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="reset" wire:click="decide('replaced')" wire:loading.attr="disabled">{{ __('account::appeals.replace') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="unlock" wire:click="decide('revoked')" wire:loading.attr="disabled">{{ __('account::restrictions.lift') }}</x-wirechat::button>
    </div>
</div>
