{{-- The chat's own month calendar. The owner gives `x-effect="sync({...})"` and listens to
     `wc-calendar-pick` and `wc-calendar-month`. --}}
<div x-data="wirechatCalendar" {{ $attributes->class('w-full max-w-[21rem] select-none text-zinc-900 dark:text-white') }}>
    <div class="flex items-center justify-between">
        <button type="button" x-on:click="choosingMonth ? year-- : turn(-1)" dusk="calendar-previous"
            x-bind:aria-label="choosingMonth ? @js(__('wirechat::chat.calendar.previous_year')) : @js(__('wirechat::chat.search.previous_month'))"
            class="grid size-11 cursor-pointer place-items-center rounded-full text-xl outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 rtl:-scale-x-100 dark:hover:bg-zinc-800"><x-wirechat::glyph name="previous" :mirror="true" class="me-0!" /></button>
        <button type="button" x-on:click="toggleMonths()" x-bind:aria-expanded="choosingMonth.toString()" dusk="calendar-title"
            title="{{ __('wirechat::chat.calendar.choose_month') }}"
            class="min-h-11 cursor-pointer rounded-full px-3 text-sm font-semibold capitalize outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800"
            aria-live="polite" x-text="choosingMonth ? year : title"></button>
        <button type="button" x-on:click="choosingMonth ? year++ : turn(1)" dusk="calendar-next"
            x-bind:aria-label="choosingMonth ? @js(__('wirechat::chat.calendar.next_year')) : @js(__('wirechat::chat.search.next_month'))"
            class="grid size-11 cursor-pointer place-items-center rounded-full text-xl outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 rtl:-scale-x-100 dark:hover:bg-zinc-800"><x-wirechat::glyph name="next" :mirror="true" class="me-0!" /></button>
    </div>

    <div x-show="choosingMonth" x-cloak class="grid grid-cols-3 gap-1 py-2">
        <template x-for="month in months" :key="month.value">
            <button type="button" x-on:click="chooseMonth(month.value)" x-text="month.name" dusk="calendar-month"
                x-bind:aria-pressed="(month.value === viewMonth).toString()"
                class="wc-gradient-pressed min-h-11 cursor-pointer rounded-full text-sm capitalize outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 aria-pressed:bg-primary-600 aria-pressed:text-white dark:hover:bg-zinc-800 dark:aria-pressed:bg-primary-600"></button>
        </template>
    </div>

    <div x-show="!choosingMonth" x-on:keydown="key($event)">
        <div class="grid grid-cols-7 text-center text-xs font-medium text-zinc-500 dark:text-zinc-400">
            <template x-for="(name, index) in weekdays" :key="index"><abbr class="py-1 uppercase no-underline" x-bind:title="name.long" x-text="name.short"></abbr></template>
        </div>
        <div class="grid grid-cols-7 place-items-center text-sm" role="group" x-bind:aria-label="title">
            <template x-for="(cell, index) in cells" :key="index">
                <span class="grid h-11 w-full place-items-center">
                    <button type="button" x-show="cell" x-text="cell?.day" x-on:click="pick(cell?.date)" dusk="calendar-day"
                        x-bind:data-date="cell?.date" x-bind:aria-label="cell?.label" x-bind:tabindex="cell?.date === cursor ? 0 : -1"
                        x-bind:aria-disabled="(!cell?.active).toString()" x-bind:aria-pressed="(cell?.date === picked).toString()"
                        x-bind:aria-current="isToday(cell?.date) ? 'date' : false"
                        class="wc-gradient-pressed size-10 cursor-pointer rounded-full font-semibold tabular-nums outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 aria-[current=date]:ring-1 aria-[current=date]:ring-inset aria-[current=date]:ring-primary-500 aria-disabled:cursor-default aria-disabled:font-normal aria-disabled:text-zinc-400 aria-disabled:hover:bg-transparent aria-pressed:bg-primary-600 aria-pressed:text-white aria-pressed:hover:bg-primary-600 dark:hover:bg-zinc-800 dark:aria-disabled:text-zinc-600 dark:aria-disabled:hover:bg-transparent"></button>
                </span>
            </template>
        </div>
    </div>
</div>
