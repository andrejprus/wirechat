<div class="flex flex-col gap-3">
    @include('app::admin.search', ['label' => __('account::admin.users.search')])

    <div class="flex flex-wrap items-end gap-3 text-sm">
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::usercard.show') }}
            <x-wirechat::select wire:model.live="filter" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($filters as $value)
                    <option value="{{ $value }}">{{ __('account::usercard.filters.'.$value) }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::usercard.sort') }}
            <x-wirechat::select wire:model.live="sort" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($sorts as $value)
                    <option value="{{ $value }}">{{ __('account::usercard.sorts.'.$value) }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <x-wirechat::label class="flex flex-col gap-1">
            {{ __('account::usercard.per_page') }}
            <x-wirechat::select wire:model.live.number="perPage" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ($sizes as $value)
                    <option value="{{ $value }}">{{ $value }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::label>
        <x-wirechat::button size="sm" wire:click="export" wire:loading.attr="disabled">{{ __('account::moderation.filters.export') }}</x-wirechat::button>
    </div>

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($users as $user)
            <li wire:key="user-{{ $user['id'] }}" dusk="admin-user-{{ $user['id'] }}" class="flex flex-wrap items-center gap-3 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium wrap-anywhere" dir="auto">{{ $user['name'] }}</p>
                    <p class="text-sm text-zinc-500 wrap-anywhere dark:text-zinc-400">{{ $user['email'] }}</p>
                    <p class="text-xs text-zinc-500 wrap-anywhere dark:text-zinc-400">
                        {{ $user['username'] ? '@'.$user['username'].' · ' : '' }}{{ $user['place'] ? $user['place'].' · ' : '' }}{{ __('account::admin.nav.groups') }}: {{ $user['groups'] }} · {{ __('account::admin.statistics.conversations') }}: {{ $user['chats'] }} · {{ __('account::admin.statistics.messages') }}: {{ $user['messages'] }}
                    </p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('account::usercard.registered') }}: {{ $user['registered'] }} @if ($user['seen'])· {{ __('account::usercard.last_sign_in') }}: {{ $user['seen'] }}@endif
                    </p>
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

                <x-wirechat::button size="sm" wire:click="open({{ $user['id'] }})" wire:loading.attr="disabled">
                    {{ __('account::usercard.open') }}
                </x-wirechat::button>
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
