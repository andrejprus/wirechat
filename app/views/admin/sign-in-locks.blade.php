<div>
    <x-wirechat::card :title="__('account::signins.locks.title')" icon="ban">
        <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
            @forelse ($locks as $lock)
                <li wire:key="lock-{{ $lock['id'] }}" class="flex flex-wrap items-center justify-between gap-3 py-2">
                    <div class="min-w-0 wrap-anywhere">
                        <p class="font-semibold" dir="auto">{{ $lock['title'] }}</p>
                        <p class="text-zinc-500 dark:text-zinc-400">
                            {{ __('account::signins.locks.scope.'.$lock['scope']) }} · {{ $lock['ip'] }} · {{ __('account::signins.locks.failures', ['count' => $lock['failures']]) }} · {{ __('account::signins.locks.until', ['time' => $lock['until']]) }}
                        </p>
                    </div>
                    @if ($canLift)
                        <x-wirechat::button size="sm" icon="unlock" wire:click="lift({{ $lock['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::signins.locks.confirm') }}">{{ __('account::signins.locks.lift') }}</x-wirechat::button>
                    @endif
                </li>
            @empty
                <li class="py-2 text-zinc-500 dark:text-zinc-400">{{ __('account::signins.locks.none') }}</li>
            @endforelse
        </ul>
    </x-wirechat::card>
</div>
