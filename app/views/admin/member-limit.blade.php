<form wire:submit="saveLimit" wire:key="limit-{{ $row['id'] }}" class="flex min-w-0 flex-col gap-2 @2xl:flex-row @2xl:items-end">
    <div class="w-full min-w-0 @2xl:max-w-xs">
        @include('app::admin.field', ['name' => 'limitEnd', 'label' => __('account::groups.manage.read_only_until'), 'long' => false, 'inputType' => 'date'])
    </div>
    <div class="wc-bar">
        <x-wirechat::button type="submit" size="sm" variant="primary" icon="check" class="min-h-10" wire:loading.attr="disabled">{{ __('account::lists.save_changes') }}</x-wirechat::button>
        <x-wirechat::button size="sm" icon="x" class="min-h-10" wire:click="cancelLimit">{{ __('account::announcements.cancel') }}</x-wirechat::button>
    </div>
</form>
