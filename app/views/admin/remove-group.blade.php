<form wire:submit="remove" class="flex w-full flex-col gap-3 rounded-xl border border-red-300 p-3 text-sm dark:border-red-800">
    <p>{{ __('account::groups.removal.happens') }}</p>
    @include('app::admin.field', ['name' => 'confirmName', 'label' => __('account::groups.removal.type_name', ['name' => $group['name']]), 'long' => false])
    @include('app::admin.confirm')
    <x-wirechat::label class="flex items-center gap-2">
        <x-wirechat::input type="checkbox" wire:model="notifyMembers" class="rounded border-zinc-300 dark:border-zinc-600" />
        {{ __('account::groups.removal.notify') }}
    </x-wirechat::label>
    <div class="flex flex-wrap gap-2">
        <x-wirechat::button type="submit" size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:loading.attr="disabled"
            wire:confirm="{{ __('account::groups.removal.confirm') }}">{{ __('account::admin.groups.delete') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="x" wire:click="cancelRemove">{{ __('account::restrictions.back') }}</x-wirechat::button>
    </div>
</form>
