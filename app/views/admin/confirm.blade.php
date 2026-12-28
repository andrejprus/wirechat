<x-wirechat::label class="flex flex-col gap-1 text-sm">
    {{ __('account::restrictions.reason') }}
    <x-wirechat::select wire:model="confirmReason" class="rounded-lg border border-zinc-200 bg-white py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
        <option value=""></option>
        @foreach ($reasons as $category => $items)
            <optgroup label="{{ $category }}">
                @foreach ($items as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </x-wirechat::select>
</x-wirechat::label>
@error('confirmReason') <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error> @enderror
@include('app::admin.field', ['name' => 'confirmComment', 'label' => __('account::restrictions.note'), 'long' => true])
@include('app::admin.field', ['name' => 'confirmSecret', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
