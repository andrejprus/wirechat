{{-- content --}}
<div class="grid gap-2 w-full ">

    {{-- Upload Files --}}
    @if ($this->panel()->hasFileAttachments())
        <x-wirechat::label wire:loading.class="cursor-progress" x-data="wirechatAttachments('files')"
            class="cursor-pointer">
            <x-wirechat::input wire:loading.attr="disabled" wire:target="sendMessage"
                dusk="file-upload-input"
                ::disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                multiple

                   accept="{{ collect($this->panel()->getFileMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"

                   class="sr-only peer" />

            <div
                class="w-full  flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer">

                <span>
                    <x-wirechat::icons.folder-fill class="bi bi-folder-fill w-6 h-6 text-wc-brand" />
                </span>

                <span class=" dark:text-white">
                   @lang('wirechat::chat.actions.upload_file.label')
                </span>
            </div>
        </x-wirechat::label>
    @endif

    {{-- Upload Media --}}
    @if ($this->panel()->hasMediaUploads())
        <x-wirechat::label wire:loading.class="cursor-progress" x-data="wirechatAttachments('media')"
            class="cursor-pointer">

            {{-- Trigger image upload --}}
            <x-wirechat::input dusk="media-upload-input" wire:loading.attr="disabled"
                wire:target="sendMessage"
                ::disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                multiple
                   accept="{{ collect($this->panel()->getMediaUploadMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"

                   class="sr-only peer" />

            <div
                class="w-full flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer">

                <span class="">
                    <x-wirechat::icons.photo-solid class="w-6 h-6 text-wc-brand" />
                </span>

                <span class=" dark:text-white">
                   @lang('wirechat::chat.actions.upload_media.label')
                </span>
            </div>
        </x-wirechat::label>
    @endif

</div>
