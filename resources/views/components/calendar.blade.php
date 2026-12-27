{{-- The chat's own month calendar. The owner gives `x-effect="sync({...})"` and listens to
     `wc-calendar-pick`, `wc-calendar-range` and `wc-calendar-month`. --}}
<div x-data="wirechatCalendar" {{ $attributes->class('w-full max-w-[21rem] select-none text-zinc-900 dark:text-white') }}>
    <div class="flex items-center gap-1">
        <x-wirechat::shared.icon-button glyph="previous" :mirror="true" :label="__('wirechat::chat.search.previous_month')" x-on:click="turn(-1)" dusk="calendar-previous" />
        <select x-on:change="chooseMonth($el.value)" aria-label="{{ __('wirechat::search.month') }}" dusk="calendar-month"
            class="min-h-11 min-w-0 flex-1 cursor-pointer rounded-lg border border-zinc-200 bg-white ps-2 pe-6 text-base capitalize outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800">
            <template x-for="option in months" :key="option.value"><option x-bind:value="option.value" x-bind:selected="option.value === selectedMonth" x-text="option.name"></option></template>
        </select>
        <select x-on:change="chooseYear($el.value)" aria-label="{{ __('wirechat::search.year') }}" dusk="calendar-year"
            class="min-h-11 w-21 shrink-0 cursor-pointer rounded-lg border border-zinc-200 bg-white ps-2 pe-6 text-base tabular-nums outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-800">
            <template x-for="option in years" :key="option"><option x-bind:value="option" x-bind:selected="option === selectedYear" x-text="option"></option></template>
        </select>
        <x-wirechat::shared.icon-button glyph="next" :mirror="true" :label="__('wirechat::chat.search.next_month')" x-on:click="turn(1)" x-bind:disabled="latest" dusk="calendar-next" class="disabled:cursor-default disabled:opacity-40" />
    </div>

    <div x-on:keydown="key($event)">
        <div class="grid grid-cols-7 text-center text-xs font-medium text-zinc-500 dark:text-zinc-400">
            <template x-for="(name, index) in weekdays" :key="index"><abbr class="py-1 uppercase no-underline" x-bind:title="name.long" x-text="name.short"></abbr></template>
        </div>
        <div class="grid grid-cols-7 place-items-center text-sm" role="group" x-bind:aria-label="title">
            <template x-for="(cell, index) in cells" :key="index">
                <span class="grid h-11 w-full place-items-center">
                    <button type="button" x-show="cell" x-text="cell?.day" x-on:click="pick(cell?.date)" dusk="calendar-day"
                        x-bind:data-date="cell?.date" x-bind:tabindex="cell?.date === cursor ? 0 : -1"
                        x-bind:aria-label="cell?.marked ? cell.label + ', ' + $el.dataset.hasMessages : cell?.label" data-has-messages="{{ __('wirechat::search.has_messages') }}"
                        x-bind:data-marked="(!!cell?.marked).toString()" x-bind:data-between="(!!cell?.between).toString()"
                        x-bind:aria-disabled="(!cell?.active).toString()" x-bind:aria-pressed="(!!cell?.chosen).toString()"
                        x-bind:aria-current="isToday(cell?.date) ? 'date' : false"
                        class="wc-gradient-pressed relative size-10 cursor-pointer rounded-full font-semibold tabular-nums outline-hidden after:absolute after:bottom-1 after:start-1/2 after:size-1 after:-translate-x-1/2 after:rounded-full after:bg-current after:opacity-0 rtl:after:translate-x-1/2 data-[marked=true]:after:opacity-100 data-[between=true]:bg-primary-100 dark:data-[between=true]:bg-primary-900 hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 aria-[current=date]:ring-1 aria-[current=date]:ring-inset aria-[current=date]:ring-primary-500 aria-disabled:cursor-default aria-disabled:font-normal aria-disabled:text-zinc-400 aria-disabled:hover:bg-transparent aria-pressed:bg-primary-600 aria-pressed:text-white aria-pressed:hover:bg-primary-600 dark:hover:bg-zinc-800 dark:aria-disabled:text-zinc-600 dark:aria-disabled:hover:bg-transparent"></button>
                </span>
            </template>
        </div>
    </div>
    <p x-show="anchor" x-cloak role="status" class="text-center text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::search.pick_end') }}</p>
</div>
