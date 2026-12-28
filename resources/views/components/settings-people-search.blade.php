{{--
    Finds a person and offers what to do with them. The method receives the
    person and whether to let them through; "picks" lists those two.
--}}
@props(['model', 'dusk', 'results', 'searching', 'method', 'picks', 'buttonDusk', 'allow', 'deny', 'denyIcon' => 'never'])

<div class="px-3">
    <div class="relative">
        <x-wirechat::settings-icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4! -translate-y-1/2 text-zinc-500 dark:text-zinc-400" />
        <input type="search" wire:model.live.debounce.400ms="{{ $model }}" autocomplete="off" data-wc-people-search
            aria-label="{{ __('wirechat::presence.settings.search') }}" placeholder="{{ __('wirechat::presence.settings.search') }}"
            dusk="{{ $dusk }}"
            class="wc-gradient-surface w-full rounded-lg border-zinc-200 bg-white py-2 ps-9 text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
    </div>
</div>
<div role="status" class="px-3 empty:hidden">
    <div wire:loading.delay wire:target="{{ $model }}" class="w-full"><x-wirechat::skeleton shape="rows" :count="2" :announce="false" /></div>
    <span class="sr-only" wire:loading.delay wire:target="{{ $model }}">{{ __('wirechat::chat.accessibility.loading') }}</span>
</div>
@if ($searching)
    <div>
        @forelse ($results as $person => $name)
            <x-wirechat::settings-person :name="$name" wire:key="{{ $dusk }}-result-{{ $person }}">
                @foreach ($picks as [$allowed, $label])
                    <button type="button" wire:click="$call(@js($method), @js((string) $person), @js($allowed))"
                        wire:loading.attr="disabled" wire:target="{{ $method }}"
                        dusk="{{ $buttonDusk }}-{{ $allowed ? $allow : $deny }}"
                        class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full border border-zinc-300 px-3 py-1 text-[13px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:border-zinc-600">
                        <x-wirechat::settings-icon :name="$allowed ? 'always' : $denyIcon" class="size-4!" />
                        {{ $label }}
                    </button>
                @endforeach
            </x-wirechat::settings-person>
        @empty
            <div class="wc-settings-row">
                <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="no-results" /></span>
                {{ __('wirechat::presence.settings.no_results') }}
            </div>
        @endforelse
    </div>
@endif
