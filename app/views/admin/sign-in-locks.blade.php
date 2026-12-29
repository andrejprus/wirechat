<div>
    <x-wirechat::card :title="__('account::signins.locks.title')" icon="ban">
        <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
            @forelse ($locks as $lock)
                <li wire:key="lock-{{ $lock['id'] }}" class="wc-entry">
                    @if ($lock['title'])
                        <x-wirechat::line :value="$lock['title']" class="font-semibold" dir="auto" />
                    @endif
                    @if ($lock['email'])
                        <x-wirechat::line :value="__('account::records.fields.email').': '.$lock['email']" dir="auto" />
                    @endif
                    <span class="flex-1 truncate text-zinc-500 dark:text-zinc-400" title="{{ __('account::signins.locks.scope.'.$lock['scope']) }} · {{ $lock['ip'] }} · {{ __('account::signins.locks.failures', ['count' => $lock['failures']]) }} · {{ __('account::signins.locks.until', ['time' => $lock['until']]) }}">{{ __('account::signins.locks.scope.'.$lock['scope']) }} · {{ $lock['ip'] }} · {{ __('account::signins.locks.failures', ['count' => $lock['failures']]) }} · {{ __('account::signins.locks.until', ['time' => $lock['until']]) }}</span>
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
