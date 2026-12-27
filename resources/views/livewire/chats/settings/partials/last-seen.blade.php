<section class="space-y-3 text-left" aria-labelledby="{{ $this->wirechatElementId('settings-last-seen-heading') }}" dusk="settings-last-seen">
    <div class="px-3">
        <h3 id="{{ $this->wirechatElementId('settings-last-seen-heading') }}" class="text-sm font-semibold">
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
                <span class="min-w-0 flex-1">
                    {{ __('wirechat::presence.settings.'.$choice) }}
                    @if ($choice === 'contacts')
                        <small>{{ __('wirechat::presence.settings.contacts_hint') }}</small>
                    @endif
                </span>
                <span aria-hidden="true" @class(['text-wc-brand font-semibold', 'invisible' => $lastSeenVisibility !== $choice])>&#10003;</span>
            </button>
        @endforeach
    </div>

    @foreach ($lastSeenLists as $list => $exceptions)
        @if ($exceptions->isNotEmpty())
            <div wire:key="last-seen-list-{{ $list }}">
                <h4 class="px-3 pb-1 text-[13px] font-semibold text-zinc-600 dark:text-zinc-400">{{ __('wirechat::presence.settings.'.$list) }}</h4>
                <div class="wc-settings-group">
                    @foreach ($exceptions as $exception)
                        <div class="wc-settings-row" wire:key="last-seen-exception-{{ $exception->id }}">
                            <span class="min-w-0 flex-1 truncate">{{ $exception->peer?->wirechat_name }}</span>
                            <button type="button" wire:click="removeLastSeenException(@js($exception->id))"
                                wire:loading.attr="disabled" wire:target="removeLastSeenException"
                                class="shrink-0 cursor-pointer rounded-full px-2 py-1 text-[13px] text-red-700 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400">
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
        <input type="search" wire:model.live.debounce.400ms="lastSeenSearch" autocomplete="off"
            aria-label="{{ __('wirechat::presence.settings.search') }}" placeholder="{{ __('wirechat::presence.settings.search') }}"
            dusk="settings-last-seen-search"
            class="w-full rounded-lg border-zinc-200 bg-white text-sm text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
    </div>

    @if ($lastSeenSearching)
        <div class="wc-settings-group">
            @forelse ($lastSeenResults as $person => $name)
                <div class="wc-settings-row flex-wrap" wire:key="last-seen-result-{{ $person }}">
                    <span class="min-w-0 flex-1 truncate">{{ $name }}</span>
                    @foreach (['always' => true, 'never' => false] as $list => $allowed)
                        <button type="button" wire:click="addLastSeenException(@js((string) $person), @js($allowed))"
                            wire:loading.attr="disabled" wire:target="addLastSeenException"
                            dusk="settings-last-seen-{{ $list }}"
                            class="shrink-0 cursor-pointer rounded-full border border-zinc-300 px-2 py-1 text-[13px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600">
                            {{ __('wirechat::presence.settings.'.$list) }}
                        </button>
                    @endforeach
                </div>
            @empty
                <div class="wc-settings-row">{{ __('wirechat::presence.settings.no_results') }}</div>
            @endforelse
        </div>
    @endif
</section>
