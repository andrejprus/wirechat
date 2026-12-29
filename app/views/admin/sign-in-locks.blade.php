<div>
    <x-wirechat::card :title="__('account::signins.locks.title')" :icon="$sectionGlyphs['sign_in_locks'] ?? 'lock'">
        <ul class="divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
            @forelse ($locks as $lock)
                <li wire:key="lock-{{ $lock['id'] }}" class="wc-entry">
                    @if ($lock['title'])
                        <x-wirechat::line :value="$lock['title']" class="font-semibold" dir="auto" />
                    @elseif ($lock['email'])
                        <span class="flex min-w-0 items-center gap-1.5"><x-wirechat::glyph :name="$fieldGlyphs['email'] ?? 'send'" flush class="shrink-0" /><x-wirechat::line :value="__('account::records.fields.email').': '.$lock['email']" dir="auto" /></span>
                    @endif
                    <span class="flex-1 truncate text-zinc-500 dark:text-zinc-400" title="{{ __('account::signins.locks.scope.'.$lock['scope']) }} · {{ $lock['ip'] }} · {{ __('account::signins.locks.failures', ['count' => $lock['failures']]) }} · {{ __('account::signins.locks.until', ['time' => $lock['until']]) }}">{{ __('account::signins.locks.scope.'.$lock['scope']) }} · {{ $lock['ip'] }} · {{ __('account::signins.locks.failures', ['count' => $lock['failures']]) }} · {{ __('account::signins.locks.until', ['time' => $lock['until']]) }}</span>
                    @if ($canLift)
                        <x-wirechat::button size="sm" icon="unlock" wire:click="lift({{ $lock['id'] }})" wire:loading.attr="disabled" wire:confirm="{{ __('account::signins.locks.confirm') }}">{{ __('account::signins.locks.lift') }}</x-wirechat::button>
                    @endif
                </li>
            @empty
                <li><x-wirechat::empty-state :icon="$sectionGlyphs['sign_in_locks'] ?? 'lock'" compact>{{ __('account::signins.locks.none') }}</x-wirechat::empty-state></li>
            @endforelse
        </ul>
    </x-wirechat::card>
</div>
