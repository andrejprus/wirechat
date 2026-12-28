{{-- A searchable multiple choice of countries, for a component that uses PicksCountries. --}}
@props(['rows', 'chosen'])

<div {{ $attributes->class('flex min-w-0 flex-col gap-2') }} dusk="country_picker">
    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::countries.hint') }}</p>

    @if ($chosen !== [])
        <ul class="flex max-h-24 flex-wrap gap-1.5 overflow-y-auto">
            @foreach ($chosen as $country)
                <li wire:key="chosen-country-{{ $country['value'] }}" class="min-w-0">
                    <x-wirechat::button variant="plain" wire:click="toggleCountry('{{ $country['value'] }}')"
                        aria-label="{{ __('wirechat::countries.remove', ['country' => $country['label']]) }}"
                        class="flex min-h-8 max-w-full cursor-pointer items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-1 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-zinc-800">
                        <span aria-hidden="true">{{ $country['flag'] }}</span>
                        <span class="truncate">{{ $country['label'] }}</span>
                        <x-wirechat::glyph name="x" bare class="size-3 shrink-0" />
                    </x-wirechat::button>
                </li>
            @endforeach
        </ul>
        <x-wirechat::button icon="x" variant="link" wire:click="clearCountries" class="self-start">{{ __('wirechat::countries.clear') }}</x-wirechat::button>
    @endif

    <x-wirechat::input type="search" wire:model.live.debounce="countrySearch" autocomplete="off"
        aria-label="{{ __('wirechat::countries.search') }}" placeholder="{{ __('wirechat::countries.search') }}"
        class="wc-input w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />

    @if ($rows === [])
        <p class="py-4 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::countries.none') }}</p>
    @else
        <div wire:loading.delay wire:target="countrySearch" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
        <ul wire:loading.delay.remove wire:target="countrySearch" class="flex flex-col">
            @foreach ($rows as $country)
                <li wire:key="country-{{ $country['value'] }}">
                    <x-wirechat::button variant="plain" wire:click="toggleCountry('{{ $country['value'] }}')"
                        :aria-pressed="$country['selected'] ? 'true' : 'false'"
                        class="flex min-h-11 w-full min-w-0 cursor-pointer items-center gap-3 rounded-lg px-2 py-1 text-start outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                        <span aria-hidden="true" class="shrink-0 text-xl">{{ $country['flag'] }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $country['label'] }}</span>
                        <x-wirechat::selection-mark :selected="$country['selected']" />
                    </x-wirechat::button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
