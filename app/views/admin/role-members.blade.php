<ul class="flex max-w-2xl flex-col divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
    @foreach ($row['members'] as $member)
        <li wire:key="held-{{ $member['id'] }}" class="flex flex-wrap items-center gap-2 py-2">
            <span class="flex min-w-0 flex-1 flex-col">
                @include('app::admin.ref', ['ref' => $member['ref']])
                <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('account::roles.assigned', ['name' => $member['by'] ?? '—', 'date' => $member['at']]) }}
                    @include('app::admin.ref', ['ref' => $member['assigner']])
                    @if ($member['until']) , {{ __('account::roles.until', ['date' => $member['until']]) }} @endif
                    @if ($member['expired']) , {{ __('account::roles.expired') }} @endif
                </span>
            </span>
            <x-wirechat::button size="sm" icon="user-minus" wire:click="revoke({{ $member['id'] }})" wire:loading.attr="disabled">{{ __('account::roles.revoke') }}</x-wirechat::button>
        </li>
    @endforeach
</ul>
