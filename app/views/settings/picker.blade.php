{{-- A field with a list of choices in the chat's own style. The value stays the
     plain string the form has always stored. --}}
<div wire:ignore x-data="appPicker" data-field="details.{{ $field }}" data-url="{{ route('account.options', $picker['list']) }}"
    data-free="{{ $picker['free'] ? '1' : '0' }}" data-multi="{{ $picker['multi'] ? '1' : '0' }}"
    data-detect="{{ $field === 'timezone' ? __('account::profile.detect') : '' }}" data-remove="{{ __('account::profile.remove') }}"
    @if ($field === 'occupation')
        data-icons="wc-occupation-{{ $this->getId() }}-" data-value="{{ $details['occupation'] ?? '' }}" data-icon="{{ $picker['icon'] }}"
    @endif
    x-effect="read($wire.details[$el.dataset.field.slice(8)])" x-on:focusout="leave($event)" dusk="picker-{{ $field }}">
    <div class="flex min-h-11 w-full flex-wrap items-center gap-1.5 rounded-xl border border-zinc-300 bg-transparent px-2 py-1 focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 dark:border-zinc-600">
        @if ($picker['multi'])
            <template x-for="tag in tags" x-bind:key="tag">
                <span class="inline-flex max-w-full items-center gap-1 rounded-full bg-zinc-100 py-1 ps-3 pe-1 text-sm dark:bg-zinc-800">
                    <span class="truncate" dir="auto" x-text="tag"></span>
                    <button type="button" x-on:click="remove(tag)" x-bind:aria-label="removeLabel(tag)" dusk="picker-remove"
                        class="grid size-7 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none pointer-coarse:size-9 dark:hover:bg-zinc-700">&times;</button>
                </span>
            </template>
        @endif
        @if ($field === 'country_code')
            <span class="app-flag shrink-0 ps-1 text-xl leading-none" aria-hidden="true" translate="no" dusk="picker-flag"
                x-show="flag" x-text="flag" @if ($picker['flag'] === '') x-cloak @endif>{{ $picker['flag'] }}</span>
        @endif
        @if ($field === 'occupation')
            @include('app::settings.occupation-icons', ['prefix' => 'wc-occupation-'.$this->getId().'-'])
            <svg x-show="icon" @if ($picker['icon'] === '') x-cloak @endif class="ms-1 size-5 shrink-0 text-zinc-500 dark:text-zinc-400" aria-hidden="true" dusk="picker-icon">
                <use @if ($picker['icon'] !== '') href="#wc-occupation-{{ $this->getId() }}-{{ $picker['icon'] }}" @endif x-bind:href="iconHref(icon)" />
            </svg>
        @endif
        <input x-ref="input" id="wc-{{ $field }}-{{ $this->getId() }}" type="text" role="combobox" aria-autocomplete="list" autocomplete="off" dir="auto"
            aria-controls="wc-{{ $field }}-list-{{ $this->getId() }}" aria-expanded="false" x-bind:aria-expanded="open.toString()" x-bind:aria-activedescendant="activeId"
            value="{{ $picker['multi'] ? '' : $picker['label'] }}" x-bind:placeholder="placeholder" dusk="picker-input-{{ $field }}"
            placeholder="{{ $field === 'timezone' ? __('account::profile.detect') : ($picker['multi'] ? __('account::profile.add_hint') : '') }}"
            data-hint="{{ $picker['multi'] ? __('account::profile.add_hint') : '' }}"
            x-on:focus="show()" x-on:click="show()" x-on:mouseup="keepSelection($event)" x-on:input="typed()" x-on:keydown="key($event)" x-on:paste="paste($event)"
            class="h-9 min-w-24 flex-1 border-0 bg-transparent px-1 text-base focus:ring-0 focus:outline-none"
            @error('details.'.$field) aria-invalid="true" aria-describedby="wc-details-{{ $field }}-{{ $this->getId() }}" @enderror>
        @unless ($picker['multi'])
            <button type="button" x-show="value" x-cloak x-on:click="clear()" aria-label="{{ __('account::profile.clear') }}" dusk="picker-clear-{{ $field }}"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-lg text-zinc-500 hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:outline-none pointer-coarse:size-11 dark:hover:bg-zinc-800">&times;</button>
        @endunless
    </div>
    <ul x-ref="list" x-show="open" x-cloak id="wc-{{ $field }}-list-{{ $this->getId() }}" role="listbox" aria-label="{{ __('account::profile.'.$field) }}" tabindex="-1"
        class="mt-1 max-h-60 overflow-y-auto overscroll-contain rounded-xl border border-zinc-200 bg-white p-1 dark:border-zinc-700 dark:bg-zinc-900">
        <template x-for="(option, index) in shown" x-bind:key="option.value">
            <li role="presentation">
                <p x-show="heading(index)" x-text="option.group" aria-hidden="true" class="px-2 pt-2 pb-1 text-xs font-semibold text-zinc-500"></p>
                <div role="option" x-bind:id="optionId(index)" x-bind:aria-selected="chosen(option).toString()" x-bind:data-active="index === active ? '' : null"
                    x-on:mousedown.prevent x-on:click="pick(option)" dir="auto" dusk="picker-option"
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm hover:bg-zinc-100 aria-selected:font-semibold data-active:bg-zinc-100 pointer-coarse:min-h-11 dark:hover:bg-zinc-800 dark:data-active:bg-zinc-800">
                    <template x-if="option.flag">
                        <span class="app-flag shrink-0 text-lg leading-none" aria-hidden="true" translate="no" x-text="option.flag"></span>
                    </template>
                    <template x-if="option.icon">
                        <svg class="size-5 shrink-0 text-zinc-500 dark:text-zinc-400" aria-hidden="true">
                            <use x-bind:href="iconHref(option.icon)" />
                        </svg>
                    </template>
                    <span class="min-w-0" x-text="option.label"></span>
                </div>
            </li>
        </template>
        <li x-show="open && ! shown.length" role="presentation" class="px-2 py-3 text-sm text-zinc-500">
            {{ $picker['free'] ? __('account::profile.own_value') : __('account::profile.empty') }}
        </li>
    </ul>
    @if ($field === 'city')
        <p class="mt-1 text-xs text-zinc-500">{{ __('account::profile.attribution') }}</p>
    @endif
</div>
