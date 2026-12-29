<form wire:submit="purge" class="flex min-w-0 flex-col gap-3 rounded-lg border border-red-300 p-4 text-sm dark:border-red-900">
    <p>{{ $row['kind'] === 'group' ? __('account::groups.removal.happens') : __('account::removal.happens.'.$row['variant']) }}</p>
    @include('app::admin.confirm')
    <div class="wc-bar">
        <x-wirechat::button type="submit" size="sm" variant="danger" icon="trash" wire:loading.attr="disabled"
            data-wc-danger wire:confirm="{{ __('account::removal.confirm_purge') }}">{{ __('account::removal.purge_now') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="x" wire:click="cancelPurge">{{ __('account::announcements.cancel') }}</x-wirechat::button>
    </div>
</form>
