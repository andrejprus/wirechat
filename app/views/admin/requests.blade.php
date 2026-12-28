<h2 class="flex items-center gap-2 font-semibold"><x-wirechat::glyph name="inbox" />{{ __('account::removal.requests') }}</h2>
<ul class="flex flex-col divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
    @forelse ($requests as $entry)
        <li wire:key="request-{{ $entry['id'] }}" class="flex flex-wrap items-center gap-3 py-3">
            <x-wirechat::avatar :src="$entry['avatar']['src']" class="size-10" />
            <div class="min-w-0 flex-1">
                @if ($entry['account'])
                    @include('app::admin.ref', ['ref' => $entry['account']])
                @else
                    <p class="font-medium">{{ __('account::admin.groups.deleted_account') }}</p>
                @endif
                @include('app::admin.ref', ['ref' => $entry['ref']])
                @include('app::admin.ref', ['ref' => $entry['handler']])
                <p>{{ __('account::removal.request_types.'.$entry['type']) }} · {{ __('account::removal.request_states.'.$entry['status']) }}</p>
                <p @class(['flex items-center gap-1 text-zinc-500 dark:text-zinc-400', '!text-red-600 dark:!text-red-400' => $entry['late']])>
                    <x-wirechat::glyph name="clock" />{{ $entry['sent'] }}@if ($entry['due']) · {{ __('account::removal.due', ['date' => $entry['due']]) }}@endif
                </p>
            </div>
            @if ($entry['status'] === 'new')
                <x-wirechat::button size="sm" icon="check" wire:click="answer({{ $entry['id'] }}, 'done')" wire:loading.attr="disabled">{{ __('account::removal.request_states.done') }}</x-wirechat::button>
                <x-wirechat::button size="sm" icon="x" wire:click="answer({{ $entry['id'] }}, 'rejected')" wire:loading.attr="disabled">{{ __('account::removal.request_states.rejected') }}</x-wirechat::button>
            @endif
        </li>
    @empty
        <li class="flex flex-col items-center gap-2 py-6 text-zinc-500 dark:text-zinc-400"><x-wirechat::glyph name="inbox" bare class="size-8" />{{ __('account::admin.empty') }}</li>
    @endforelse
</ul>
