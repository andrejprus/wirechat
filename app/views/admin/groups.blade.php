<div class="flex flex-col gap-3">
    @if ($this->deleted)
        <p role="status" class="rounded-lg bg-zinc-100 p-3 text-sm dark:bg-zinc-800">{{ __('account::groups.removal.done') }}</p>
    @endif

    @include('app::admin.search', ['label' => __('account::admin.groups.search')])

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($groups as $group)
            <li wire:key="group-{{ $group['id'] }}" dusk="admin-group-{{ $group['id'] }}" class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium wrap-anywhere" dir="auto">{{ $group['name'] }}</p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.groups.members_count', ['count' => $group['members']]) }} · {{ $group['created'] }}</p>
                </div>
                <x-wirechat::button size="sm" wire:click="show({{ $group['id'] }})" wire:loading.attr="disabled">
                    {{ __('account::admin.groups.members') }}
                </x-wirechat::button>
                <x-wirechat::button size="sm" wire:click="manage({{ $group['id'] }})" wire:loading.attr="disabled">
                    {{ __('account::restrictions.manage') }}
                </x-wirechat::button>
                <x-wirechat::button size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:click="askRemove({{ $group['id'] }})" wire:loading.attr="disabled">
                    {{ __('account::admin.groups.delete') }}
                </x-wirechat::button>
                @if ($this->removingId === $group['id'])
                    @include('app::admin.remove-group')
                @endif
            </li>
        @empty
            <li class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')
</div>
