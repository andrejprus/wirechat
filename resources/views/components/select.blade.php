{{-- Every dropdown of the product. The attributes go to the native select underneath, which holds the value,
     so that wire:model, x-model and forms work as with any select; "class" places the box around it.
     Every choice has a picture: its own in "glyphs" (value => name, or [name, colour]), else "glyph".
     A choice whose text already starts with a picture, such as a flag or an emoji, keeps that one. --}}
@props(['glyph' => 'list', 'glyphs' => []])

<wc-picker {{ $attributes->only('class')->class('wc-picker') }}>
    <select {{ $attributes->except('class') }}>{{ $slot }}</select>
    <span wire:ignore data-wc-picker-face>
        <x-wirechat::button variant="plain" class="wc-choice-trigger" data-wc-picker-trigger aria-haspopup="listbox" aria-expanded="false">
            <span data-wc-picker-chosen class="contents"></span>
            <span data-wc-picker-value class="min-w-0 flex-1 truncate" dir="auto"></span>
            <x-wirechat::icons.chevron-down-bold class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" />
        </x-wirechat::button>
        <div popover data-wc-picker-list
            class="wc-picker-list wc-dropdown-panel border-zinc-200 bg-white p-1 text-zinc-900 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900 dark:text-white">
            <x-wirechat::input type="search" hidden data-wc-picker-search autocomplete="off"
                placeholder="{{ __('wirechat::chats.inputs.search.placeholder') }}" aria-label="{{ __('wirechat::chats.inputs.search.placeholder') }}"
                class="mb-1 min-h-11 w-full shrink-0 rounded-md border border-zinc-200 bg-transparent px-3 text-base outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700" />
            <div role="listbox" data-wc-picker-options class="min-h-0 overflow-y-auto overscroll-contain"></div>
            <p hidden role="status" data-wc-picker-empty class="px-2 py-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::lists.none_found') }}</p>
        </div>
        <template data-wc-picker-option>
            <x-wirechat::dropdown-item role="option" tabindex="-1" class="min-h-10 shrink-0 aria-disabled:cursor-default aria-disabled:opacity-50 aria-selected:font-semibold pointer-coarse:min-h-11">
                <span data-wc-picker-label class="min-w-0 flex-1 wrap-anywhere" dir="auto"></span>
                <x-wirechat::glyph name="check" data-wc-picker-check class="text-wc-brand" />
            </x-wirechat::dropdown-item>
        </template>
        <template data-wc-picker-group>
            <p role="presentation" class="px-2 pt-2 pb-1 text-xs font-semibold text-zinc-500 dark:text-zinc-400"></p>
        </template>
    </span>
    {{-- Outside the ignored face: the choices may change with the component. --}}
    <template data-wc-picker-fallback wire:key="wc-picture-{{ $glyph }}"><x-wirechat::glyph :name="$glyph" /></template>
    @foreach ($pictures as $picture)
        <template data-wc-picker-icon="{{ $picture['value'] }}" wire:key="wc-picture-{{ $picture['value'] }}-{{ $picture['name'] }}"><x-wirechat::glyph :name="$picture['name']" class="{{ $picture['colour'] }}" /></template>
    @endforeach
</wc-picker>
