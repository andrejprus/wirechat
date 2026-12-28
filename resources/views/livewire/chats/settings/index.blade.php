<x-wirechat::settings-page data-wc-settings-index
    x-data="wirechatSettings"
    x-on:keydown.escape="escapeSearch($event)"
    x-on:wc-profile-updated.window="{{ isset($profileEditor) || $hasStatuses ? '$wire.$refresh()' : '' }}"
    :home="true" :title="__('wirechat::chats.settings.heading')"
    :title-id="'wc-title-'.$this->getId()" heading-dusk="settings-heading">
    @include('wirechat::livewire.scripts')

    <div class="wc-gradient-surface mx-4 mb-2 flex shrink-0 items-center gap-2 rounded-xl bg-white px-3 text-zinc-500 focus-within:ring-2 focus-within:ring-primary-500 dark:bg-zinc-900 dark:text-zinc-400" role="search">
        <x-wirechat::settings-icon name="search" />
        <x-wirechat::input x-ref="search" x-model="query" type="text" role="searchbox" dusk="settings-search"
            x-on:keydown.enter="openMatch($event)"
            autocomplete="off" spellcheck="false"
            class="h-11 min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-zinc-900 placeholder:text-zinc-500 focus:ring-0 focus:outline-none dark:text-zinc-100 dark:placeholder:text-zinc-400"
            placeholder="{{ __('wirechat::chats.settings.search.placeholder') }}"
            aria-label="{{ __('wirechat::chats.settings.search.placeholder') }}" />
        <x-wirechat::button variant="plain" x-cloak x-show="query" x-on:click="clearSearch()" dusk="settings-search-clear"
            class="-me-2 flex size-9 items-center justify-center rounded-full hover:bg-zinc-100 dark:hover:bg-zinc-800"
            aria-label="{{ __('wirechat::chats.settings.search.clear') }}">
            <x-wirechat::icons.x class="size-4" />
        </x-wirechat::button>
    </div>

    <div class="wc-settings-body" x-ref="settingsBody">
        <div x-show="!term" class="wc-settings-profile flex flex-col items-center gap-2 pt-3 pb-4 text-center">
            <div class="relative shrink-0">
                <div class="wc-settings-picture relative grid size-20 place-items-center overflow-hidden rounded-full bg-linear-to-br from-primary-400 to-primary-600 text-[28px] font-semibold text-white" aria-hidden="true">
                    {{ $initials }}
                    @if (filled($profileAvatar))
                        <img wire:key="wc-settings-avatar-{{ md5((string) $profileAvatar) }}" src="{{ $profileAvatar }}"
                            alt="" class="absolute inset-0 size-full object-cover" x-on:error="$el.hidden = true">
                    @endif
                </div>
                @isset ($profileEditor)
                    <x-wirechat::actions.open-chats-drawer :component="$profileEditor" :widget="$this->isWidget()" :panel="$this->panel"
                        class="absolute -end-1 -bottom-1">
                        <x-wirechat::button variant="plain" dusk="settings-edit-profile" data-wc-opens="{{ $profileEditor }}"
                            x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)" class="wc-gradient wc-settings-edit grid size-9 place-items-center rounded-full border-[3px] border-zinc-100 bg-primary-600 text-white transition-colors hover:bg-primary-700 dark:border-zinc-950"
                            aria-label="{{ __('wirechat::chats.settings.edit_profile') }}">
                            <x-wirechat::settings-icon name="edit" class="size-4" />
                        </x-wirechat::button>
                    </x-wirechat::actions.open-chats-drawer>
                @endisset
            </div>
            <div class="min-w-0 max-w-full">
                <h3 class="text-xl leading-6 font-semibold" dusk="settings-name" dir="auto">{{ $profileName }}</h3>
                @if (filled($profileSubtitle))
                    <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400" dir="auto">{{ $profileSubtitle }}</p>
                @endif
                @if ($hasStatuses)
                    <x-wirechat::status-entry :status="$ownStatus" :widget="$this->isWidget()" :panel="$this->panel" class="mt-2 flex justify-center" />
                @endif
            </div>
        </div>

        <h3 class="wc-settings-label" dusk="settings-general-heading" x-show="!term">
            {{ __('wirechat::chats.settings.general.heading') }}
        </h3>
        <div class="wc-settings-group wc-settings-list">
            @isset ($profileEditor)
                <x-wirechat::actions.open-chats-drawer :component="$profileEditor" :widget="$this->isWidget()" :panel="$this->panel"
                    x-cloak x-show="term && matches($el.firstElementChild)">
                    <x-wirechat::settings-link icon="edit" dusk="settings-result-profile" data-wc-opens="{{ $profileEditor }}"
                        x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)"
                        :label="__('wirechat::chats.settings.edit_profile')" :keywords="$profileKeywords ?? ''" :description="$profileName" />
                </x-wirechat::actions.open-chats-drawer>
            @endisset
            @foreach ($sections as $key => $section)
                <x-wirechat::actions.open-chats-drawer :component="$section['component']" :widget="$this->isWidget()" :panel="$this->panel"
                    x-show="!term || matches($el.firstElementChild)">
                    <x-wirechat::settings-link :icon="$section['icon']" dusk="settings-option-{{ str_replace('_', '-', $key) }}"
                        :data-wc-settings-default="$loop->first" data-wc-opens="{{ $section['component'] }}"
                        x-bind:aria-current="isCurrentSection($el.dataset.wcOpens)"
                        :label="__('wirechat::chats.settings.options.'.$key.'.label')"
                        :description="__('wirechat::chats.settings.options.'.$key.'.description')" />
                </x-wirechat::actions.open-chats-drawer>
                @foreach ($section['items'] as $setting => $label)
                    <x-wirechat::actions.open-chats-drawer :component="$section['component']" :widget="$this->isWidget()" :panel="$this->panel"
                        :focus-setting="$setting" x-cloak x-show="term && matches($el.firstElementChild)">
                        <x-wirechat::settings-link :icon="($section['itemIcons'] ?? false) ? $setting : $section['icon']" :tone="$section['icon']" dusk="settings-result-{{ $setting }}"
                            :label="$label" :keywords="$section['keywords'][$setting] ?? ''"
                            :description="__('wirechat::chats.settings.options.'.$key.'.label')" />
                    </x-wirechat::actions.open-chats-drawer>
                @endforeach
            @endforeach

            {{-- A host's own preferences place the entry themselves, beside the language. --}}
            @isset ($preferencesView)
                @include($preferencesView)
            @else
                @include('wirechat::livewire.chats.settings.partials.date-time-entry')
            @endisset
        </div>

        <p x-cloak x-show="term && !firstMatch" role="status" dusk="settings-empty" class="px-4 py-12 text-center text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('wirechat::chats.settings.search.empty') }}
        </p>

        @isset ($footerView)
            <div x-show="!term" class="wc-settings-group mt-4">
                @include($footerView)
            </div>
        @endisset

        {{-- Plain text after the last block, such as a version number. --}}
        @isset ($footnoteView)
            <div x-show="!term">
                @include($footnoteView)
            </div>
        @endisset
    </div>
</x-wirechat::settings-page>
