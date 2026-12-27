{{-- The dates of a search: quick choices, one day or a period, the calendar and typed dates.
     The owner listens to `wc-calendar-pick` on this element. --}}
<div {{ $attributes->class('flex flex-col items-center gap-2') }} x-on:wc-calendar-month="showMonth($event.detail.month)" x-on:wc-calendar-range="rangePicked($event.detail)">
    <div class="flex w-full flex-wrap justify-center gap-1" role="group">
        @foreach (['today' => __('wirechat::chat.message_groups.today'), 'yesterday' => __('wirechat::chat.message_groups.yesterday'), 'week' => __('wirechat::search.last_7_days'), 'days30' => __('wirechat::search.last_30_days'), 'month' => __('wirechat::search.this_month')] as $preset => $label)
            <x-wirechat::search.chip glyph="clock" data-preset="{{ $preset }}" dusk="search-preset-{{ $preset }}" x-on:click="choosePreset($el.dataset.preset)" x-bind:aria-pressed="(preset === $el.dataset.preset).toString()">{{ $label }}</x-wirechat::search.chip>
        @endforeach
    </div>
    <div class="flex flex-wrap justify-center gap-1" role="group">
        <x-wirechat::search.chip glyph="calendar" dusk="search-single-day" x-on:click="choosePeriod(false)" x-bind:aria-pressed="(!period).toString()">{{ __('wirechat::search.single_day') }}</x-wirechat::search.chip>
        <x-wirechat::search.chip glyph="list" dusk="search-period" x-on:click="choosePeriod(true)" x-bind:aria-pressed="period.toString()">{{ __('wirechat::search.period') }}</x-wirechat::search.chip>
    </div>
    <p x-show="period" x-cloak class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::search.pick_end') }}</p>
    <x-wirechat::calendar x-effect="sync({ month, picked: date, since, until, range: period, marked, max: today, first: firstMonth })" />
    <div class="flex w-full max-w-[21rem] flex-wrap items-end gap-2">
        <label class="min-w-32 flex-1 text-xs text-zinc-600 dark:text-zinc-400">
            <span x-show="period" x-cloak>{{ __('wirechat::search.since') }}</span>
            <span x-show="!period">{{ __('wirechat::chat.search.date') }}</span>
            <input type="date" dusk="search-since" x-bind:value="since" x-bind:max="today" x-on:change="typedDate(period ? 'since' : 'day', $el.value)"
                class="mt-0.5 min-h-11 w-full rounded-lg border border-zinc-200 bg-white px-2 text-base text-zinc-900 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:scheme-dark">
        </label>
        <label x-show="period" x-cloak class="min-w-32 flex-1 text-xs text-zinc-600 dark:text-zinc-400">
            <span>{{ __('wirechat::search.until') }}</span>
            <input type="date" dusk="search-until" x-bind:value="until" x-bind:max="today" x-on:change="typedDate('until', $el.value)"
                class="mt-0.5 min-h-11 w-full rounded-lg border border-zinc-200 bg-white px-2 text-base text-zinc-900 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:scheme-dark">
        </label>
        <x-wirechat::button variant="secondary" x-show="since || until" x-cloak x-on:click="clearDates()" dusk="search-date-clear" class="min-h-11">
            <x-wirechat::glyph name="x" />{{ __('wirechat::chat.calendar.clear') }}
        </x-wirechat::button>
    </div>
</div>
