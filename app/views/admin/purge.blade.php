<form wire:submit="purge" class="flex max-w-2xl flex-col gap-3 rounded-lg border border-red-300 p-4 text-sm dark:border-red-900">
    <p>{{ $row['kind'] === 'group' ? __('account::groups.removal.happens') : __('account::removal.happens.'.$row['variant']) }}</p>
    @include('app::admin.confirm')
    <div class="flex flex-wrap gap-2">
        <x-wirechat::button type="submit" size="sm" variant="danger" icon="trash" wire:loading.attr="disabled"
            data-wc-danger wire:confirm="{{ __('account::removal.confirm_purge') }}">{{ __('account::removal.purge_now') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="x" wire:click="cancelPurge">{{ __('account::restrictions.back') }}</x-wirechat::button>
    </div>
</form>
