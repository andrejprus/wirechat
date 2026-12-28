<section>
    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="link" />{{ __('account::groups.invites.title') }}</h3>
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($invites as $invite)
            <li wire:key="invite-{{ $invite['id'] }}" class="flex flex-wrap items-center gap-3 py-2">
                <x-wirechat::avatar :src="$invite['avatar']['src']" class="size-8" />
                <p class="min-w-0 flex-1">
                    <span class="font-medium" dir="auto">{{ $invite['name'] }}</span> <span class="break-all">{{ $invite['link'] }}</span> · {{ $invite['by'] ?? '—' }}
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('account::groups.columns.created') }}: {{ $invite['created'] }}
                        · {{ __('account::groups.invites.expires') }}: {{ $invite['expires'] ?? __('account::restrictions.forever') }}
                        · {{ __('account::groups.invites.used') }}: {{ $invite['used'] }} / {{ $invite['limit'] ?? '∞' }}
                    </span>
                </p>
                <span class="flex items-center gap-1"><x-wirechat::glyph :name="$invite['active'] ? 'check' : 'ban'" />{{ __($invite['active'] ? 'account::groups.invites.active' : 'account::groups.invites.inactive') }}</span>
                @if ($canManage && ! $invite['revoked'])
                    <x-wirechat::button size="sm" icon="x" wire:click="revokeInvite({{ $invite['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::groups.invites.revoke') }}?">{{ __('account::groups.invites.revoke') }}</x-wirechat::button>
                @endif
            </li>
        @empty
            <li class="py-4 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</section>
<section class="flex flex-col gap-2">
    <h3 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="inbox" />{{ __('account::groups.requests.title') }}</h3>
    @if ($canManage)
        @include('app::admin.field', ['name' => 'rejectReason', 'label' => __('account::groups.requests.reject_reason'), 'long' => false])
    @endif
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($requests as $request)
            <li wire:key="join-{{ $request['id'] }}" class="flex flex-wrap items-center gap-3 py-2">
                <x-wirechat::avatar :src="$request['avatar']['src']" class="size-8" />
                <p class="min-w-0 flex-1">
                    <span class="font-medium" dir="auto">{{ $request['name'] ?? __('account::admin.groups.deleted_account') }}</span> · {{ __('account::groups.requests.states.'.$request['status']) }}
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $request['sent'] }}@if ($request['at']) · {{ $request['by'] }} · {{ $request['at'] }}@endif @if ($request['why']) · {{ $request['why'] }}@endif</span>
                </p>
                @if ($canManage && $request['pending'])
                    <x-wirechat::button size="sm" icon="check" wire:click="decideRequest({{ $request['id'] }}, 'approve')" wire:loading.attr="disabled">{{ __('account::groups.requests.approve') }}</x-wirechat::button>
                    <x-wirechat::button size="sm" icon="x" wire:click="decideRequest({{ $request['id'] }}, 'reject')" wire:loading.attr="disabled">{{ __('account::groups.requests.reject') }}</x-wirechat::button>
                @endif
            </li>
        @empty
            <li class="py-4 text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</section>
