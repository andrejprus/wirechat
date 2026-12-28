{{-- One choice of a few, each with its drawing. The first stands for none. --}}
<div id="{{ $field['id'] }}" role="radiogroup" aria-label="{{ $field['label'] }}" class="flex flex-wrap gap-1.5" dusk="choice-{{ $field['name'] }}"
    @if ($field['error'] !== '') aria-invalid="true" tabindex="-1" @endif>
    <x-wirechat::label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-zinc-200 px-3 text-sm has-checked:border-primary-500 has-checked:bg-primary-500/10 has-checked:font-semibold has-focus-visible:ring-2 has-focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:border-zinc-700">
        <x-wirechat::input type="radio" class="sr-only" wire:model="details.{{ $field['name'] }}" name="{{ $field['id'] }}" value="" />
        {{ __('account::background.not_specified') }}
    </x-wirechat::label>
    @foreach ($field['choices'] as $choice)
        <x-wirechat::label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-zinc-200 px-3 text-sm has-checked:border-primary-500 has-checked:bg-primary-500/10 has-checked:font-semibold has-focus-visible:ring-2 has-focus-visible:ring-primary-500 pointer-coarse:min-h-11 dark:border-zinc-700">
            <x-wirechat::input type="radio" class="sr-only" wire:model="details.{{ $field['name'] }}" name="{{ $field['id'] }}" value="{{ $choice['value'] }}" />
            @include('app::settings.fields.icon', ['icon' => $choice['icon']])
            {{ $choice['label'] }}
        </x-wirechat::label>
    @endforeach
</div>
