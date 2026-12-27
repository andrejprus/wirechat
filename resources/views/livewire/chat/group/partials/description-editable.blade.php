<x-wirechat::info.card>
    <div @dusk="edit_description_section" x-data="wirechatGroupField" @click.outside="editing=false" class="flex items-center gap-2 py-2 ps-4 pe-2">
        <div class="min-w-0 flex-1">
            <div x-show="!editing">
                @if (blank($storedDetails['description'] ?? null))
                    <p class="text-sm text-primary-700 dark:text-primary-300">{{ __('wirechat::chat.group.info.labels.add_description') }}</p>
                @else
                    <p class="wrap-anywhere whitespace-pre-line text-[15px] dark:text-white" dir="auto">{{ $storedDetails['description'] }}</p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.info.inputs.description.label') }}</p>
                @endif
            </div>

            <x-wirechat::textarea x-ref="groupDescriptionInput" x-cloak maxlength="500" rows="3" x-bind:hidden="!editing" id="{{ $this->wirechatElementId('description') }}" aria-label="{{ __('wirechat::chat.group.info.inputs.description.label') }}" wire:model.live.blur='description'
                :aria-invalid="$errors->has('description') ? 'true' : null"
                :aria-describedby="$errors->has('description') ? 'group-description-error-'.$this->getId() : null"
                class="w-full resize-none border-0 border-b border-zinc-300 bg-transparent p-0 text-[15px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white"></x-wirechat::textarea>

            @error('description')
                <x-wirechat::field-error id="group-description-error-{{ $this->getId() }}">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        <x-wirechat::info.field-button :label="__('wirechat::chat.accessibility.edit_description')" x-ref="editButton" x-on:click="edit($refs.groupDescriptionInput)" x-bind:hidden="editing" />
        <x-wirechat::info.field-button action="save" :label="__('wirechat::chat.accessibility.save_description')" x-cloak @click="finish()" x-show="editing" />
    </div>
</x-wirechat::info.card>
