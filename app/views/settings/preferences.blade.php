@if (! $this->isWidget())
    <div x-data="{ expanded: false, mode: window.WirechatAppearance?.mode ?? 'system' }"
        x-on:wc-appearance-changed.window="mode = $event.detail"
        x-show="window.WirechatAppearance && (!term || matches($refs.appearance))"
        x-on:keydown.escape="if (expanded) { expanded = false; $refs.appearance.focus(); $event.stopPropagation() }">
        <button type="button" class="wc-settings-row" x-ref="appearance" dusk="settings-appearance"
            x-on:click="expanded = !expanded; if (expanded) $nextTick(() => $refs.modes.scrollIntoView({ block: 'nearest' }))"
            x-bind:aria-expanded="expanded" aria-controls="wc-modes-{{ $this->getId() }}"
            data-wc-search="{{ implode(' ', __('wirechat::chats.settings.appearance')) }}">
            <span class="wc-settings-symbol bg-violet-500"><x-wirechat::settings-icon name="appearance" /></span>
            <span class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-3 gap-y-0.5">
                <span>{{ __('wirechat::chats.settings.appearance.heading') }}</span>
                <span class="text-sm font-normal text-zinc-600 dark:text-zinc-400">
                    @foreach (['system', 'light', 'dark'] as $mode)
                        <span x-show="mode === '{{ $mode }}'">{{ __('wirechat::chats.settings.appearance.'.$mode) }}</span>
                    @endforeach
                </span>
            </span>
            <x-wirechat::icons.chevron-right class="size-4 shrink-0 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-90'" />
        </button>
        <fieldset id="wc-modes-{{ $this->getId() }}" x-cloak x-show="expanded" x-ref="modes" class="grid min-w-0 grid-cols-3 gap-3 px-4 pt-1 pb-4">
            <legend class="sr-only">{{ __('wirechat::chats.settings.appearance.heading') }}</legend>
            @foreach (['system', 'light', 'dark'] as $mode)
                <label class="min-w-0 cursor-pointer text-center">
                    <input type="radio" name="appearance" value="{{ $mode }}" dusk="settings-theme-{{ $mode }}"
                        x-bind:checked="mode === $el.value" x-on:change="window.WirechatAppearance.setMode($el.value)" class="peer sr-only">
                    <span aria-hidden="true" @class([
                        'relative grid h-14 content-center gap-1.5 rounded-xl border border-zinc-200 p-2.5 peer-checked:ring-2 peer-checked:ring-primary-500 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 dark:border-zinc-700',
                        'bg-[linear-gradient(115deg,#e1efff_50%,#1e2b42_50%)]' => $mode === 'system',
                        'bg-[#e1efff]' => $mode === 'light',
                        'bg-[#1e2b42]' => $mode === 'dark',
                    ])>
                        <span class="h-2.5 w-3/5 rounded-full bg-white"></span>
                        <span class="ms-auto h-2.5 w-1/2 rounded-full bg-blue-500"></span>
                    </span>
                    <span class="mt-1.5 block text-[13px] text-zinc-600 peer-checked:font-semibold peer-checked:text-primary-700 dark:text-zinc-400 dark:peer-checked:text-primary-300">
                        {{ __('wirechat::chats.settings.appearance.'.$mode) }}
                    </span>
                </label>
            @endforeach
        </fieldset>
    </div>
@endif

@include('app::auth.locale', ['inSettings' => true])
