{{-- A field with a list of choices in the chat's own style. The value stays the
     plain string the form has always stored. The picker is not redrawn after a
     request, so it names its error and hint whether they are there or not. --}}
<div wire:ignore x-data="appPicker" data-field="{{ $field['errorKey'] }}" data-url="{{ route('account.options', $field['picker']['list']) }}"
    data-emoji="{{ $field['picker']['emoji'] }}" data-free="{{ $field['picker']['free'] ? '1' : '0' }}" data-multi="{{ $field['picker']['multi'] ? '1' : '0' }}"
    data-detect="{{ $field['name'] === 'timezone' ? __('account::profile.detect') : '' }}" data-remove="{{ __('account::profile.remove') }}"
    @if ($field['picker']['iconPrefix'])
        data-icons="{{ $field['picker']['iconPrefix'] }}" data-value="{{ $field['picker']['value'] }}" data-icon="{{ $field['picker']['icon'] }}"
    @endif
    x-effect="read($wire.details[$el.dataset.field.slice(8)])" x-on:focusout="leave($event)" x-on:zone-found="fill($event.detail)" dusk="picker-{{ $field['name'] }}">
    <div class="app-field flex min-h-11.5 flex-wrap items-center gap-1.5 px-2 py-1 {{ $field['picker']['multi'] ? '' : 'pointer-coarse:py-0' }}">
        @if ($field['picker']['multi'])
            <template x-for="tag in tags" x-bind:key="tag">
                <span class="inline-flex max-w-full items-center gap-1 rounded-full bg-zinc-100 py-1 ps-3 pe-1 text-sm dark:bg-zinc-800">
                    <span class="app-emoji shrink-0" aria-hidden="true" translate="no" dusk="picker-chip-emoji" x-text="emoji(tag)"></span>
                    <span class="truncate" dir="auto" x-text="tag"></span>
                    <x-wirechat::button variant="plain" x-on:click="remove(tag)" x-bind:aria-label="removeLabel(tag)" dusk="picker-remove" icon="x" icon-class="me-0!"
                        class="grid size-7 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none pointer-coarse:size-9 dark:hover:bg-zinc-700"></x-wirechat::button>
                </span>
            </template>
        @endif
        @if ($field['name'] === 'country_code')
            <span class="app-flag shrink-0 ps-1 text-xl leading-none" aria-hidden="true" translate="no" dusk="picker-flag"
                x-show="flag" x-text="flag" @if ($field['picker']['flag'] === '') x-cloak @endif>{{ $field['picker']['flag'] }}</span>
        @endif
        @if ($field['name'] === 'timezone')
            <x-wirechat::glyph name="clock" bare class="ms-1 size-5 shrink-0 text-sky-600 dark:text-sky-400" dusk="picker-clock" />
        @endif
        @if ($field['name'] === 'city')
            <x-wirechat::icons.map-pin class="ms-1 size-5 shrink-0" dusk="picker-pin"
                x-show="value" :x-cloak="$field['picker']['label'] === ''" />
        @endif
        @if ($field['picker']['iconPrefix'])
            @include('app::settings.occupation-icons', ['prefix' => $field['picker']['iconPrefix']])
            <x-wirechat::icons.sprite x-show="icon" :x-cloak="$field['picker']['icon'] === ''" class="ms-1 size-5 shrink-0 [--wc-tone:0.55] dark:[--wc-tone:0.77]" aria-hidden="true" dusk="picker-icon"
                fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <use @if ($field['picker']['icon'] !== '') href="#{{ $field['picker']['iconPrefix'] }}{{ $field['picker']['icon'] }}" @endif x-bind:href="iconHref(icon)" />
            </x-wirechat::icons.sprite>
        @endif
        <x-wirechat::input x-ref="input" id="{{ $field['id'] }}" type="text" role="combobox" aria-autocomplete="list" autocomplete="off" dir="auto"
            aria-controls="{{ $field['id'] }}-list" aria-expanded="false" x-bind:aria-expanded="open.toString()" x-bind:aria-activedescendant="activeId"
            value="{{ $field['picker']['multi'] ? '' : $field['picker']['label'] }}" x-bind:placeholder="placeholder" dusk="picker-input-{{ $field['name'] }}"
            placeholder="{{ $field['name'] === 'timezone' ? __('account::profile.detect') : ($field['picker']['multi'] ? __('account::profile.add_hint') : '') }}"
            data-hint="{{ $field['picker']['multi'] ? __('account::profile.add_hint') : '' }}"
            x-on:focus="show()" x-on:click="show()" x-on:mouseup="keepSelection($event)" x-on:input="typed()" x-on:keydown="key($event)" x-on:paste="paste($event)"
            class="h-9 min-w-24 flex-1 border-0 bg-transparent px-1 text-base focus:ring-0 focus:outline-none"
            aria-describedby="{{ $field['errorId'] }} {{ $field['hintId'] }}"
            :aria-invalid="$errors->has($field['errorKey']) ? 'true' : null" />
        @unless ($field['picker']['multi'])
            <x-wirechat::button variant="plain" x-show="value" x-cloak x-on:click="clear()" aria-label="{{ __('account::profile.clear') }}" dusk="picker-clear-{{ $field['name'] }}" icon="x" icon-class="me-0!"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-lg text-zinc-500 hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none pointer-coarse:-my-1 pointer-coarse:size-11 dark:hover:bg-zinc-800"></x-wirechat::button>
        @endunless
    </div>
    <ul x-ref="list" x-show="open" x-cloak id="{{ $field['id'] }}-list" role="listbox" aria-label="{{ $field['label'] }}" tabindex="-1"
        class="wc-popup-in wc-gradient-surface mt-1 {{ $field['picker']['iconPrefix'] ? 'max-h-[min(28rem,55dvh)]' : 'max-h-60' }} overflow-y-auto overscroll-contain rounded-xl border border-zinc-200 bg-white p-1 dark:border-zinc-700 dark:bg-zinc-900">
        <template x-for="(option, index) in shown" x-bind:key="option.value">
            <li role="presentation">
                <p x-show="heading(index)" x-text="option.group" aria-hidden="true" class="px-2 pt-2 pb-1 text-xs font-semibold text-zinc-500"></p>
                <div role="option" x-bind:id="optionId(index)" x-bind:aria-selected="chosen(option).toString()" x-bind:data-active="index === active ? '' : null"
                    x-on:mousedown.prevent x-on:click="pick(option)" dir="auto" dusk="picker-option"
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm hover:bg-zinc-100 aria-selected:font-semibold data-active:bg-zinc-100 pointer-coarse:min-h-11 dark:hover:bg-zinc-800 dark:data-active:bg-zinc-800">
                    <template x-if="option.flag">
                        <span class="app-flag shrink-0 text-lg leading-none" aria-hidden="true" translate="no" x-text="option.flag"></span>
                    </template>
                    <template x-if="option.emoji">
                        <span class="app-emoji w-6 shrink-0 text-center text-lg leading-none" aria-hidden="true" translate="no" x-text="option.emoji"></span>
                    </template>
                    <template x-if="option.icon">
                        <x-wirechat::icons.sprite class="size-5 shrink-0 [--wc-tone:0.55] dark:[--wc-tone:0.77]" aria-hidden="true"
                            fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <use x-bind:href="iconHref(option.icon)" />
                        </x-wirechat::icons.sprite>
                    </template>
                    @if ($field['name'] === 'city')
                        <x-wirechat::icons.map-pin class="size-5 shrink-0" />
                    @else
                        {{-- A choice without a flag, an emoji or a drawing of its own. --}}
                        <template x-if="!option.flag && !option.emoji && !option.icon">
                            <x-wirechat::glyph :name="$field['name'] === 'timezone' ? 'clock' : 'plus'" bare class="size-5 shrink-0 text-sky-600 dark:text-sky-400" />
                        </template>
                    @endif
                    <span class="min-w-0" x-text="option.label"></span>
                </div>
            </li>
        </template>
        <li x-show="open && ! shown.length" role="presentation">
            <x-wirechat::empty-state icon="search" compact :title="$field['picker']['free'] ? __('account::profile.own_value') : __('account::profile.empty')" />
        </li>
    </ul>
</div>
