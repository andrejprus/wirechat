<section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-last-seen-heading') }}" dusk="settings-last-seen">
    <div class="px-3">
        <h3 id="{{ $this->wirechatElementId('settings-last-seen-heading') }}" class="flex items-center gap-2 text-sm font-semibold">
            <x-wirechat::settings-icon name="last-seen" class="size-4!" />
            {{ __('wirechat::presence.settings.heading') }}
        </h3>
        <p class="mt-1 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::presence.settings.description') }}</p>
    </div>

    <div class="wc-settings-group" role="radiogroup" aria-labelledby="{{ $this->wirechatElementId('settings-last-seen-heading') }}">
        @foreach ($lastSeenChoices as $choice)
            <button type="button" role="radio" aria-checked="{{ $lastSeenVisibility === $choice ? 'true' : 'false' }}"
                wire:key="last-seen-{{ $choice }}" wire:click="setLastSeenVisibility(@js($choice))"
                wire:loading.attr="disabled" wire:target="setLastSeenVisibility"
                dusk="settings-last-seen-{{ $choice }}" class="wc-settings-row w-full cursor-pointer text-start">
                <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon :name="$choice" /></span>
                <span class="min-w-0 flex-1">
                    {{ __('wirechat::presence.settings.'.$choice) }}
                    @if ($choice === 'contacts')
                        <small>{{ __('wirechat::presence.settings.contacts_hint') }}</small>
                    @endif
                </span>
                <x-wirechat::settings-icon name="check" @class(['text-wc-brand', 'invisible' => $lastSeenVisibility !== $choice]) />
            </button>
        @endforeach
    </div>

    @foreach ($lastSeenLists as $list => $exceptions)
        @if ($exceptions->isNotEmpty())
            <div wire:key="last-seen-list-{{ $list }}">
                <h4 class="flex items-center gap-2 px-3 pb-1 text-[13px] font-semibold text-zinc-600 dark:text-zinc-400"><x-wirechat::settings-icon :name="$list" class="size-4!" />{{ __('wirechat::presence.settings.'.$list) }}</h4>
                <div class="wc-settings-group">
                    @foreach ($exceptions as $exception)
                        <div class="wc-settings-row flex-wrap justify-end" wire:key="last-seen-exception-{{ $exception->id }}">
                            <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
                            <span class="min-w-28 flex-1 truncate">{{ $exception->peer?->wirechat_name }}</span>
                            <button type="button" wire:click="removeLastSeenException(@js($exception->id))"
                                wire:loading.attr="disabled" wire:target="removeLastSeenException"
                                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
                                <x-wirechat::settings-icon name="remove" class="size-4!" />
                                {{ __('wirechat::presence.settings.remove') }}
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    <div class="space-y-2 px-3">
        <p class="text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::presence.settings.exceptions_hint') }}</p>
        <div class="relative">
            <x-wirechat::settings-icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4! -translate-y-1/2 text-zinc-500 dark:text-zinc-400" />
            <input type="search" wire:model.live.debounce.400ms="lastSeenSearch" autocomplete="off"
                aria-label="{{ __('wirechat::presence.settings.search') }}" placeholder="{{ __('wirechat::presence.settings.search') }}"
                dusk="settings-last-seen-search"
                class="w-full rounded-lg py-2 ps-9 border-zinc-200 bg-white text-sm text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
        </div>
    </div>

    @if ($lastSeenSearching)
        <div class="wc-settings-group">
            @forelse ($lastSeenResults as $person => $name)
                <div class="wc-settings-row flex-wrap justify-end" wire:key="last-seen-result-{{ $person }}">
                    <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
                    <span class="min-w-28 flex-1 truncate">{{ $name }}</span>
                    @foreach (['always' => true, 'never' => false] as $list => $allowed)
                        <button type="button" wire:click="addLastSeenException(@js((string) $person), @js($allowed))"
                            wire:loading.attr="disabled" wire:target="addLastSeenException"
                            dusk="settings-last-seen-{{ $list }}"
                            class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border border-zinc-300 px-2 py-1 text-[13px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600">
                            <x-wirechat::settings-icon :name="$list" class="size-4!" />
                            {{ __('wirechat::presence.settings.'.$list) }}
                        </button>
                    @endforeach
                </div>
            @empty
                <div class="wc-settings-row"><span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="no-results" /></span>{{ __('wirechat::presence.settings.no_results') }}</div>
            @endforelse
        </div>
    @endif
</section>
