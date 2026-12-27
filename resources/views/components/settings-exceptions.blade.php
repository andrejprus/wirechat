{{-- The people a setting is different for. --}}
@props(['heading', 'icon', 'exceptions', 'method'])

@if ($exceptions->isNotEmpty())
    <div {{ $attributes }}>
        <h4 class="flex items-center gap-2 px-3 pb-1 text-[13px] font-semibold text-zinc-600 dark:text-zinc-400">
            <x-wirechat::settings-icon :name="$icon" class="size-4!" />
            {{ $heading }}
        </h4>
        @foreach ($exceptions as $exception)
            <x-wirechat::settings-person :name="$exception->peer?->wirechat_name" wire:key="exception-{{ $method }}-{{ $exception->id }}">
                <button type="button" data-wc-remove x-on:click="rememberRemoval($el)"
                    wire:click="$call(@js($method), @js($exception->id))" wire:loading.attr="disabled" wire:target="{{ $method }}"
                    class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:text-red-400">
                    <x-wirechat::settings-icon name="remove" class="size-4!" />
                    {{ __('wirechat::presence.settings.remove') }}
                </button>
            </x-wirechat::settings-person>
        @endforeach
    </div>
@endif
