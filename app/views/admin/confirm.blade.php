<x-wirechat::field :label="__('account::restrictions.reason')" :icon="$fieldGlyphs['reason'] ?? 'info'">
    <x-wirechat::select glyph="flag" :glyphs="$reasonGlyphs['pictures'] ?? []" wire:model="confirmReason">
        <option value=""></option>
        @foreach ($reasons as $category => $items)
            <optgroup label="{{ $category }}" data-wc-picker-key="{{ $reasonGlyphs['headings'][$category] ?? '' }}">
                @foreach ($items as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </x-wirechat::select>
</x-wirechat::field>
@error('confirmReason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
@include('app::admin.field', ['name' => 'confirmComment', 'label' => __('account::restrictions.note'), 'long' => true])
@include('app::admin.field', ['name' => 'confirmSecret', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
