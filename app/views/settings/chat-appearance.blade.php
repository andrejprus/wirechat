<x-wirechat::settings-page x-data="wirechatChatAppearance(JSON.parse($el.dataset.backgrounds))" data-saved="{{ __('wirechat::toasts.appearance_saved') }}" data-backgrounds="{{ json_encode($chatBackgroundLabels) }}"
    x-on:wc-chat-appearance-changed.window="sync()" :title="$themeHeading"
    :title-id="'wc-title-'.$this->getId()" heading-dusk="settings-chat-appearance-heading">

    <div class="wc-settings-body app-chat-content grid grid-cols-1 auto-rows-max content-start gap-4">
        @if ($themeModes)
            <fieldset class="wc-settings-group grid min-w-0 gap-2 p-2" x-data="wirechatPreferences" data-saved="{{ __('wirechat::toasts.appearance_saved') }}" x-cloak
                x-show="available" x-on:wc-appearance-changed.window="mode = $event.detail">
                <legend class="sr-only">{{ $themeHeading }}</legend>
                @foreach ($themeModes as $mode => $label)
                    <x-wirechat::label class="relative block min-w-0 cursor-pointer"
                        x-bind:data-wc-setting="mode === '{{ $mode }}' ? 'theme' : null">
                        <x-wirechat::input type="radio" name="wc-theme-{{ $this->getId() }}" value="{{ $mode }}" dusk="settings-theme-{{ $mode }}"
                            aria-label="{{ $label }}" aria-describedby="wc-theme-hint-{{ $mode }}-{{ $this->getId() }}"
                            x-bind:checked="mode === $el.value" x-on:change="setMode($el.value)" class="peer sr-only" />
                        <span class="flex min-h-18 items-center gap-3 rounded-xl border-2 border-transparent py-2 ps-2 pe-12 transition-colors hover:bg-zinc-100 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-500 dark:hover:bg-zinc-800 dark:peer-checked:border-primary-400 dark:peer-checked:bg-primary-400/15">
                            @include('app::settings.theme-icon', ['mode' => $mode])
                            <span class="min-w-0">
                                <span class="block text-[15px] font-semibold">{{ $label }}</span>
                                <span class="block text-[13px] leading-snug text-zinc-600 dark:text-zinc-400"
                                    id="wc-theme-hint-{{ $mode }}-{{ $this->getId() }}">{{ $themeHints[$mode] ?? '' }}</span>
                            </span>
                        </span>
                        {{-- The empty ring of a choice not taken lies under the mark of the chosen one. --}}
                        <span aria-hidden="true" class="absolute end-4 top-1/2 size-6 -translate-y-1/2 rounded-full border-2 border-zinc-300 dark:border-zinc-600"></span>
                        <span aria-hidden="true" class="wc-gradient absolute end-4 top-1/2 hidden size-6 -translate-y-1/2 items-center justify-center rounded-full bg-primary-600 text-white peer-checked:flex">
                            <x-wirechat::icons.check class="size-4 stroke-[2.5]" />
                        </span>
                    </x-wirechat::label>
                @endforeach
            </fieldset>
        @endif

        <figure dusk="settings-chat-preview" class="app-chat-preview flex flex-col justify-center gap-3 rounded-2xl p-4">
            <figcaption class="sr-only">{{ __('app::auth.chat_appearance.preview') }}</figcaption>
            <div class="flex max-w-[85%] flex-col self-start rounded-[1.25rem] bg-[var(--wc-light-secondary)] px-3 py-2 text-black dark:bg-[var(--wc-dark-secondary)] dark:text-white">
                <p class="wc-message-text wrap-anywhere">{{ __('app::auth.chat_appearance.incoming') }}</p>
                <span aria-hidden="true" class="ms-auto text-[11px] text-gray-700 dark:text-gray-300">17:20</span>
            </div>
            <div class="wc-shadow wc-primary-tone-bg flex max-w-[85%] flex-col self-end rounded-[1.25rem] px-3 py-2">
                <p class="wc-message-text wrap-anywhere dark:text-white">{{ __('app::auth.chat_appearance.outgoing') }}</p>
                <span aria-hidden="true" @class([
                    'ms-auto text-[11px] dark:text-white/90',
                    'text-white/90' => $hasSolidColorTone,
                    'text-zinc-700' => ! $hasSolidColorTone,
                ])>17:21</span>
            </div>
        </figure>

        <div class="wc-settings-group app-chat-controls divide-y divide-zinc-100 text-[15px] dark:divide-zinc-800">
            <div class="px-4 pt-4 pb-1.5" data-wc-setting="text_size">
                <div class="flex items-center justify-between gap-2 font-semibold">
                    <x-wirechat::label for="wc-chat-size-{{ $this->getId() }}">{{ __('app::auth.chat_appearance.text_size') }}</x-wirechat::label>
                    <span class="text-primary-700 tabular-nums dark:text-primary-300" aria-hidden="true"
                        dusk="settings-size-value" x-text="size"></span>
                </div>
                <div class="flex items-center gap-3">
                    <span aria-hidden="true" class="text-xs font-medium text-zinc-600 dark:text-zinc-400">A</span>
                    <x-wirechat::input type="range" min="12" max="20" step="1" id="wc-chat-size-{{ $this->getId() }}"
                        dusk="settings-text-size" x-bind:value="size" x-on:input="setSize($el.valueAsNumber)" x-on:change="announceSaved()"
                        class="h-11 min-w-0 flex-1 cursor-pointer rounded-lg accent-primary-600 focus-visible:outline-2 focus-visible:outline-primary-500 dark:accent-primary-400" />
                    <span aria-hidden="true" class="text-[22px] font-medium text-zinc-600 dark:text-zinc-400">A</span>
                </div>
            </div>

            @if ($chatBackgroundLabels)
                <fieldset class="min-w-0 px-4 pt-4 pb-5">
                    <legend class="sr-only">{{ __('app::auth.chat_appearance.background') }}</legend>
                    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                        <span class="font-semibold" aria-hidden="true">{{ __('app::auth.chat_appearance.background') }}</span>
                        <span class="text-sm text-zinc-600 dark:text-zinc-400" aria-hidden="true"
                            dusk="settings-background-value" x-text="backgroundLabel"></span>
                    </div>
                    <div class="grid grid-cols-5 gap-2">
                        @foreach ($chatBackgroundLabels as $key => $label)
                            <x-wirechat::label class="relative min-w-0 cursor-pointer" title="{{ $label }}"
                                x-bind:data-wc-setting="background === '{{ $key }}' ? 'background' : null">
                                <x-wirechat::input type="radio" name="wc-background-{{ $this->getId() }}" value="{{ $key }}"
                                    dusk="settings-background-{{ $key }}" class="peer sr-only" aria-label="{{ $label }}"
                                    x-bind:checked="background === $el.value" x-on:change="setBackground($el.value)" />
                                <span aria-hidden="true" data-wc-chat-background="{{ $key }}"
                                    class="app-chat-swatch block aspect-square min-h-11 rounded-xl border border-black/10 peer-checked:ring-2 peer-checked:ring-primary-600 peer-checked:ring-offset-2 peer-checked:ring-offset-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 dark:border-white/15 dark:peer-checked:ring-primary-400 dark:peer-checked:ring-offset-zinc-900">
                                </span>
                                <span aria-hidden="true" class="wc-gradient absolute inset-0 m-auto hidden size-6 items-center justify-center rounded-full bg-primary-600 text-white shadow-sm peer-checked:flex">
                                    <x-wirechat::icons.check class="size-4 stroke-[2.5]" />
                                </span>
                            </x-wirechat::label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>

        <p class="px-3 text-center text-[13px] text-zinc-600 dark:text-zinc-400" role="status">
            <span x-show="!temporary">{{ __('app::auth.chat_appearance.hint') }}</span>
            <span x-cloak x-show="temporary" dusk="settings-chat-temporary">{{ __('app::auth.chat_appearance.temporary') }}</span>
        </p>
    </div>

    <x-wirechat::settings-footer>
        <x-wirechat::button variant="plain" class="wc-settings-group min-h-11 w-full rounded-xl! px-3 py-2 text-[15px] font-semibold text-primary-700 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-primary-500 aria-disabled:text-zinc-500 dark:text-primary-300 dark:hover:bg-zinc-800 dark:aria-disabled:text-zinc-400"
            dusk="settings-chat-reset" x-bind:aria-disabled="isDefault" x-on:click="reset()" icon="reset">
            {{ __('app::auth.chat_appearance.reset') }}
        </x-wirechat::button>
    </x-wirechat::settings-footer>
</x-wirechat::settings-page>
