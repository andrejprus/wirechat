<div class="flex flex-col gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <x-wirechat::button size="sm" wire:click="back" wire:loading.attr="disabled">{{ __('account::admin.groups.back') }}</x-wirechat::button>
        <div class="min-w-0 flex-1">
            <h2 class="font-semibold wrap-anywhere" dir="auto">{{ $group['name'] }}</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.groups.members_count', ['count' => $group['members']]) }}</p>
        </div>
        <x-wirechat::button size="sm" icon="trash" class="!text-red-700 dark:!text-red-400" wire:click="askRemove({{ $group['id'] }})" wire:loading.attr="disabled">
            {{ __('account::admin.groups.delete') }}
        </x-wirechat::button>
        @if ($this->removingId === $group['id'])
            @include('app::admin.remove-group')
        @endif
    </div>

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @foreach ($members as $member)
            <li wire:key="member-{{ $member['id'] }}" class="flex items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium wrap-anywhere" dir="auto">{{ $member['name'] }}</p>
                    @if ($member['email'])
                        <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $member['email'] }}</p>
                    @endif
                </div>
                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $member['role'] }}</span>
            </li>
        @endforeach
    </ul>

    @include('app::admin.pager')
</div>
