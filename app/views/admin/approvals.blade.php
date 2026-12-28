<div class="flex flex-col gap-3 text-sm wrap-anywhere">
    @include('app::admin.loading')
    @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($requests as $request)
            <li wire:key="approval-{{ $request['id'] }}" class="flex flex-wrap items-center gap-3 py-3">
                <x-wirechat::avatar :src="$request['avatar']['src']" class="size-9" />
                <p class="min-w-0 flex-1">
                    <span class="font-medium" dir="auto">{{ $request['kind'] }}: {{ $request['label'] }}</span>
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $request['by'] }} · {{ $request['at'] }}</span>
                </p>
                @if ($request['open'])
                    @if ($request['allowed'] && ! $request['own'])
                        <x-wirechat::button size="sm" icon="check" wire:click="decide({{ $request['id'] }}, true)" wire:loading.attr="disabled">{{ __('account::approvals.approve') }}</x-wirechat::button>
                    @endif
                    @if ($request['allowed'])
                        <x-wirechat::button size="sm" icon="x" wire:click="decide({{ $request['id'] }}, false)" wire:loading.attr="disabled">{{ __($request['own'] ? 'account::approvals.withdraw' : 'account::approvals.refuse') }}</x-wirechat::button>
                    @endif
                @else
                    <span class="flex items-center gap-1"><x-wirechat::glyph :name="$request['approved'] ? 'check' : 'ban'" />{{ __($request['approved'] ? 'account::approvals.approved' : 'account::approvals.refused') }} · {{ $request['decider'] }}</span>
                @endif
            </li>
        @empty
            <li class="py-8 text-center text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>
</div>
