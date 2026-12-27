{{-- Who sees when the person was last online, and the exceptions. --}}
<p id="{{ $this->wirechatElementId('settings-last-seen-description') }}" class="px-3 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">
    {{ __('wirechat::presence.settings.description') }}
</p>
<x-wirechat::settings-audience :choices="$lastSeenChoices" :selected="$lastSeenVisibility" method="setLastSeenVisibility"
    dusk="settings-last-seen" :labelledby="$this->wirechatElementId('settings-last-seen').'-title'"
    :describedby="$this->wirechatElementId('settings-last-seen-description')" />
<x-wirechat::settings-exceptions :heading="__('wirechat::presence.settings.always')" icon="always" :exceptions="$lastSeenLists['always']"
    method="removeLastSeenException" wire:key="last-seen-always" />
<x-wirechat::settings-exceptions :heading="__('wirechat::presence.settings.never')" icon="never" :exceptions="$lastSeenLists['never']"
    method="removeLastSeenException" wire:key="last-seen-never" />
<x-wirechat::button variant="plain" data-wc-add="last-seen" x-on:click="openPicker('last-seen')" dusk="settings-last-seen-add"
    class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1 text-[13px] font-semibold outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 pointer-coarse:min-h-11">
    <x-wirechat::settings-icon name="add" class="size-4!" />
    {{ __('wirechat::privacy.add_exception') }}
</x-wirechat::button>
<div class="space-y-2" data-wc-picker="last-seen" wire:ignore.self x-show="picking === 'last-seen'" style="display: none;">
    <p class="px-3 text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">{{ __('wirechat::presence.settings.exceptions_hint') }}</p>
    <x-wirechat::settings-people-search model="lastSeenSearch" dusk="settings-last-seen-search" :results="$lastSeenResults"
        :searching="$lastSeenSearching" method="addLastSeenException" button-dusk="settings-last-seen" allow="always" deny="never"
        :picks="[[true, __('wirechat::presence.settings.always')], [false, __('wirechat::presence.settings.never')]]" />
</div>
