<div class="flex flex-col gap-3">
    @include('app::admin.search', ['label' => __('account::admin.users.search')])

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($users as $user)
            <li wire:key="user-{{ $user['id'] }}" dusk="admin-user-{{ $user['id'] }}" class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium wrap-anywhere" dir="auto">{{ $user['name'] }}</p>
                    <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $user['email'] }}</p>
                    <p class="flex flex-wrap gap-2 text-xs font-medium">
                        @if ($user['administrator'])
                            <span class="text-primary-600 dark:text-primary-400">{{ __('account::admin.users.administrator') }}</span>
                        @endif
                        @if ($user['blocked'])
                            <span class="text-red-600 dark:text-red-400">{{ __('account::admin.users.blocked') }}</span>
                        @endif
                        @if ($user['unverified'])
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('account::admin.users.unverified') }}</span>
                        @endif
                    </p>
                </div>

                <x-wirechat::button size="sm" wire:click="manage({{ $user['id'] }})" wire:loading.attr="disabled">
                    {{ __('account::restrictions.manage') }}
                </x-wirechat::button>
            </li>
        @empty
            <li class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')
</div>
