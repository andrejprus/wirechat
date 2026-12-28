<div class="flex flex-col gap-3">
    <ul class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($appeals as $appeal)
            <li wire:key="appeal-{{ $appeal['id'] }}" class="flex flex-col gap-2 py-3 text-sm wrap-anywhere">
                <p class="flex flex-wrap justify-between gap-2 font-medium">
                    <span dir="auto">{{ $appeal['name'] ?? __('account::admin.groups.deleted_account') }} · {{ __('account::restrictions.case', ['number' => $appeal['case']]) }}</span>
                    <span>{{ __('account::restrictions.appeal_states.'.$appeal['status']) }}</span>
                </p>
                <p class="text-zinc-500 dark:text-zinc-400">{{ __('account::restrictions.types.'.$appeal['type']) }} · {{ $appeal['reason'] }} · {{ $appeal['sent'] }}</p>
                <p dir="auto" class="whitespace-pre-line">{{ $appeal['body'] }}</p>
                @if ($appeal['status'] === 'new' && $this->openId !== $appeal['id'])
                    <x-wirechat::button size="sm" class="self-start" wire:click="open({{ $appeal['id'] }})">{{ __('account::restrictions.answer') }}</x-wirechat::button>
                @elseif ($appeal['status'] === 'new')
                    @include('app::admin.field', ['name' => 'answer', 'label' => __('account::restrictions.answer'), 'long' => true])
                    @include('app::admin.field', ['name' => 'newEnd', 'label' => __('account::restrictions.new_end'), 'long' => false, 'inputType' => 'date'])
                    <div class="flex flex-wrap gap-2">
                        <x-wirechat::button size="sm" wire:click="decide('upheld')" wire:loading.attr="disabled">{{ __('account::restrictions.uphold') }}</x-wirechat::button>
                        <x-wirechat::button size="sm" wire:click="decide('shortened')" wire:loading.attr="disabled">{{ __('account::restrictions.shorten') }}</x-wirechat::button>
                        <x-wirechat::button size="sm" wire:click="decide('revoked')" wire:loading.attr="disabled">{{ __('account::restrictions.lift') }}</x-wirechat::button>
                    </div>
                @else
                    <p dir="auto">{{ $appeal['answer'] }}</p>
                @endif
            </li>
        @empty
            <li class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::admin.empty') }}</li>
        @endforelse
    </ul>

    @include('app::admin.pager')
</div>
