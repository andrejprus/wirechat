<form wire:submit="remove">
    <x-wirechat::card :title="__('account::admin.groups.delete')" icon="trash" tone="danger">
        <div class="flex min-w-0 flex-col gap-3 text-sm">
            <p>{{ __('account::groups.removal.happens') }}</p>
            @include('app::admin.field', ['name' => 'confirmName', 'label' => __('account::groups.removal.type_name', ['name' => $group['name']]), 'long' => false])
            @include('app::admin.confirm')
            <x-wirechat::check :icon="$fieldGlyphs['notifyMembers'] ?? 'bell'" wire:model="notifyMembers">{{ __('account::groups.removal.notify') }}</x-wirechat::check>
            <div class="wc-bar">
                <x-wirechat::button type="submit" size="sm" variant="danger" icon="trash" wire:loading.attr="disabled"
                    data-wc-danger wire:confirm="{{ __('account::groups.removal.confirm') }}">{{ __('account::admin.groups.delete') }}</x-wirechat::button>
                <x-wirechat::button size="sm" icon="x" wire:click="cancelRemove">{{ __('account::announcements.cancel') }}</x-wirechat::button>
            </div>
        </div>
    </x-wirechat::card>
</form>
