<div class="flex flex-col gap-4 text-sm wrap-anywhere">
    <h2 class="font-semibold">{{ __('account::removal.nav') }}</h2>
    <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::removal.bin_help') }}</p>

    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($removals as $removal)
            <li wire:key="removal-{{ $removal['id'] }}" class="flex flex-col gap-2 py-3">
                <p class="font-medium" dir="auto">{{ $removal['label'] }}</p>
                <p>{{ $removal['kind'] === 'group' ? __('account::admin.nav.groups') : __('account::removal.variants.'.$removal['variant']) }} · {{ $removal['reason'] }}</p>
                @if ($removal['comment'])
                    <p dir="auto">{{ $removal['comment'] }}</p>
                @endif
                <p class="text-zinc-500 dark:text-zinc-400">
                    {{ __('account::removal.removed_by', ['name' => $removal['by'] ?? '—', 'date' => $removal['at']]) }}
                    @if ($removal['purgeAt']) · {{ __('account::removal.purge_at', ['date' => $removal['purgeAt']]) }}@endif
                </p>
                <div class="flex flex-wrap gap-2">
                    <x-wirechat::button size="sm" wire:click="restore({{ $removal['id'] }})" wire:loading.attr="disabled">{{ __('account::removal.restore') }}</x-wirechat::button>
                    @if ($removal['variant'] !== 'deactivate')
                        <x-wirechat::button size="sm" class="!text-red-700 dark:!text-red-400" wire:click="askPurge({{ $removal['id'] }})">{{ __('account::removal.purge_now') }}</x-wirechat::button>
                    @endif
                </div>
                @if ($this->purgingId === $removal['id'])
                    <form wire:submit="purge" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                        <p>{{ $removal['kind'] === 'group' ? __('account::groups.removal.happens') : __('account::removal.happens.'.$removal['variant']) }}</p>
                        @include('app::admin.confirm')
                        <div class="flex gap-2">
                            <x-wirechat::button type="submit" size="sm" class="!text-red-700 dark:!text-red-400" wire:loading.attr="disabled"
                                wire:confirm="{{ __('account::removal.confirm_purge') }}">{{ __('account::removal.purge_now') }}</x-wirechat::button>
                            <x-wirechat::button size="sm" wire:click="cancelPurge">{{ __('account::restrictions.back') }}</x-wirechat::button>
                        </div>
                    </form>
                @endif
            </li>
        @empty
            <li class="py-6 text-center text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')

    <h2 class="font-semibold">{{ __('account::removal.requests') }}</h2>
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($requests as $entry)
            <li wire:key="request-{{ $entry['id'] }}" class="flex flex-wrap items-center gap-2 py-3">
                <div class="min-w-0 flex-1">
                    <p class="font-medium" dir="auto">{{ $entry['user'] ?? __('account::admin.groups.deleted_account') }}</p>
                    <p>{{ __('account::removal.request_types.'.$entry['type']) }} · {{ __('account::removal.request_states.'.$entry['status']) }}</p>
                    <p @class(['text-zinc-500 dark:text-zinc-400', '!text-red-600 dark:!text-red-400' => $entry['late']])>
                        {{ $entry['sent'] }}@if ($entry['due']) · {{ __('account::removal.due', ['date' => $entry['due']]) }}@endif
                    </p>
                </div>
                @if ($entry['link'])
                    <x-wirechat::link class="underline" :href="$entry['link']">{{ __('account::usercard.open') }}</x-wirechat::link>
                @endif
                @if ($entry['status'] === 'new')
                    <x-wirechat::button size="sm" wire:click="answer({{ $entry['id'] }}, 'done')" wire:loading.attr="disabled">{{ __('account::removal.request_states.done') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" wire:click="answer({{ $entry['id'] }}, 'rejected')" wire:loading.attr="disabled">{{ __('account::removal.request_states.rejected') }}</x-wirechat::button>
                @endif
            </li>
        @empty
            <li class="py-6 text-center text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</div>
