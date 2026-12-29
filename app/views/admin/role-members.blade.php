<ul class="flex flex-col divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
    @foreach ($row['members'] as $member)
        <li wire:key="held-{{ $member['id'] }}" class="wc-entry">
            @include('app::admin.ref', ['ref' => $member['ref']])
            <span class="truncate text-zinc-500 dark:text-zinc-400" title="{{ __('account::roles.assigned', ['name' => $member['by'] ?? '—', 'date' => $member['at']]) }}">{{ __('account::roles.assigned', ['name' => $member['by'] ?? '—', 'date' => $member['at']]) }}</span>
            @include('app::admin.ref', ['ref' => $member['assigner']])
            <span class="flex-1 truncate text-zinc-500 dark:text-zinc-400" title="{{ $member['until'] ? __('account::roles.until', ['date' => $member['until']]) : '' }}{{ $member['expired'] ? ', '.__('account::roles.expired') : '' }}">{{ $member['until'] ? __('account::roles.until', ['date' => $member['until']]) : '' }}{{ $member['expired'] ? ', '.__('account::roles.expired') : '' }}</span>
            @if ($member['changeable'])
                <x-wirechat::button size="sm" class="shrink-0" icon="clock" wire:click="changeEnd({{ $member['id'] }})" wire:loading.attr="disabled">{{ __('account::lists.change_end') }}</x-wirechat::button>
            @endif
            <x-wirechat::button size="sm" class="shrink-0" icon="user-minus" wire:click="revoke({{ $member['id'] }})" wire:loading.attr="disabled">{{ __('account::roles.revoke') }}</x-wirechat::button>
        </li>
    @endforeach
</ul>
