{{-- A list of entries. The form holds it as one JSON text, so that saving,
     discarding and the check for a stale copy treat it as any other value. --}}
<div wire:ignore id="{{ $field['id'] }}" x-data="appRows" data-field="{{ $field['name'] }}" data-max="{{ $field['rows']['max'] }}"
    data-value="{{ $field['rows']['value'] }}" data-question="{{ __('account::background.remove_question') }}" data-remove="{{ __('account::background.remove') }}"
    x-effect="read($wire.details[$el.dataset.field])" x-on:input="write()" x-on:change="write()" x-on:discarded="reset()" class="space-y-3" dusk="rows-{{ $field['name'] }}">
    <template x-for="(row, index) in rows" x-bind:key="index">
        <div class="space-y-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700" dusk="row-{{ $field['name'] }}">
            @foreach ($field['rows']['columns'] as $column)
                @if ($column['type'] === 'choice')
                    <div role="radiogroup" aria-label="{{ $column['label'] }}" class="flex flex-wrap gap-1.5">
                        @foreach ($column['choices'] as $choice)
                            <x-wirechat::label class="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-full border border-zinc-200 px-2.5 text-sm has-checked:border-primary-500 has-checked:bg-primary-500/10 has-checked:font-semibold has-focus-visible:ring-2 has-focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:border-zinc-700">
                                <x-wirechat::input type="radio" class="sr-only" x-model="row.{{ $column['name'] }}" value="{{ $choice['value'] }}"
                                    x-bind:name="'{{ $field['id'] }}-{{ $column['name'] }}-' + index" />
                                @include('app::settings.fields.icon', ['icon' => $choice['icon']])
                                {{ $choice['label'] }}
                            </x-wirechat::label>
                        @endforeach
                    </div>
                @elseif ($column['type'] === 'check')
                    <x-wirechat::label class="flex min-h-9 cursor-pointer items-center gap-2 text-sm">
                        <x-wirechat::input type="checkbox" x-model="row.{{ $column['name'] }}" class="size-4" />
                        {{ $column['label'] }}
                    </x-wirechat::label>
                @else
                    <x-wirechat::label class="block text-xs text-zinc-600 dark:text-zinc-400">
                        {{ $column['label'] }}
                        @if ($column['type'] === 'year')
                            <x-wirechat::input type="number" inputmode="numeric" min="{{ $column['first'] }}" max="{{ $column['latest'] }}" x-model="row.{{ $column['name'] }}"
                                x-bind:disabled="ended(row, '{{ $column['name'] }}')"
                                class="wc-input mt-1 w-full rounded-lg border border-zinc-200 bg-inherit p-2 text-base text-zinc-900 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60 dark:border-zinc-700 dark:text-white" />
                        @else
                            <x-wirechat::input type="text" maxlength="{{ $column['max'] }}" autocomplete="off" dir="auto" x-model="row.{{ $column['name'] }}"
                                class="wc-input mt-1 w-full rounded-lg border border-zinc-200 bg-inherit p-2 text-base text-zinc-900 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
                        @endif
                    </x-wirechat::label>
                @endif
            @endforeach
            <x-wirechat::button variant="secondary" icon="trash" x-on:click="remove(index, $el)" dusk="row-remove">
                {{ __('account::background.remove') }}
            </x-wirechat::button>
        </div>
    </template>
    <x-wirechat::button variant="secondary" icon="plus" x-show="rows.length < max" x-on:click="add()" dusk="row-add-{{ $field['name'] }}">
        {{ __('account::background.add.'.$field['name']) }}
    </x-wirechat::button>
</div>
