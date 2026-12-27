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

            <textarea x-ref="groupDescriptionInput" x-cloak maxlength="500" rows="3" x-bind:hidden="!editing" id="{{ $this->wirechatElementId('description') }}" aria-label="{{ __('wirechat::chat.group.info.inputs.description.label') }}" wire:model.live.blur='description'
                @error('description') aria-invalid="true" aria-describedby="group-description-error-{{ $this->getId() }}" @enderror
                class="w-full resize-none border-0 border-b border-zinc-300 bg-transparent p-0 text-[15px] outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-white"></textarea>

            @error('description')
                <p id="group-description-error-{{ $this->getId() }}" role="alert" class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.edit_description') }}" x-ref="editButton" @click="edit($refs.groupDescriptionInput)" x-bind:hidden="editing"
            class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-300 dark:hover:bg-zinc-700">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" /></svg>
        </button>
        <button type="button" x-cloak aria-label="{{ __('wirechat::chat.accessibility.save_description') }}" @click="finish()" x-show="editing"
            class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-primary-700 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-zinc-700">
            <x-wirechat::icons.check class="size-5" />
        </button>
    </div>
</x-wirechat::info.card>
