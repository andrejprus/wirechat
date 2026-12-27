<div class="px-3">
    <div class="relative">
        <x-wirechat::settings-icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4! -translate-y-1/2 text-zinc-500 dark:text-zinc-400" />
        <input type="search" wire:model.live.debounce.400ms="privacySearch" autocomplete="off"
            aria-label="{{ __('wirechat::presence.settings.search') }}" placeholder="{{ __('wirechat::presence.settings.search') }}"
            dusk="settings-privacy-search"
            class="w-full rounded-lg py-2 ps-9 border-zinc-200 bg-white text-sm text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
    </div>
</div>
@if ($privacySearching)
    <div class="wc-settings-group">
        @forelse ($privacyResults as $person => $name)
            <div class="wc-settings-row flex-wrap justify-end" wire:key="privacy-result-{{ $person }}">
                <span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="person" /></span>
                <span class="min-w-28 flex-1 truncate">{{ $name }}</span>
                @foreach ($picks as [$allowed, $label])
                    <button type="button" wire:click="addPrivacyException(@js((string) $person), @js($allowed))"
                        wire:loading.attr="disabled" wire:target="addPrivacyException"
                        dusk="settings-privacy-pick-{{ $allowed ? 'allow' : 'deny' }}"
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border border-zinc-300 px-2 py-1 text-[13px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600">
                        <x-wirechat::settings-icon :name="$allowed ? 'always' : ($privacyList === 'blocked' ? 'blocked' : 'never')" class="size-4!" />
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        @empty
            <div class="wc-settings-row"><span class="wc-settings-symbol bg-zinc-500"><x-wirechat::settings-icon name="no-results" /></span>{{ __('wirechat::presence.settings.no_results') }}</div>
        @endforelse
    </div>
@endif
