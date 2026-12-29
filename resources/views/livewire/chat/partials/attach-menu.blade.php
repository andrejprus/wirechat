<div class="grid gap-2 w-full ">

    @if ($this->panel()->hasFileAttachments())
        <x-wirechat::label wire:loading.class="cursor-progress" x-data="wirechatAttachments('files')"
            :title="$fileAccept === '' ? __('wirechat::chat.recording.unavailable') : null"
            :class="$fileAccept === '' ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'">
            @if ($fileAccept === '')
                <x-wirechat::input dusk="file-upload-input" type="file" disabled class="sr-only" />
            @else
                <x-wirechat::input wire:loading.attr="disabled" wire:target="sendMessage"
                    dusk="file-upload-input"
                    ::disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                    multiple
                    accept="{{ $fileAccept }}"
                    class="sr-only peer" />
            @endif

            <div @class([
                'w-full flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500',
                'hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer' => $fileAccept !== '',
            ])>

                <span>
                    <x-wirechat::icons.folder-fill class="bi bi-folder-fill w-6 h-6 text-wc-brand" />
                </span>

                <span class=" dark:text-white">
                   @lang('wirechat::chat.actions.upload_file.label')
                </span>
            </div>
        </x-wirechat::label>
    @endif

    @if ($this->panel()->hasMediaUploads())
        <x-wirechat::label wire:loading.class="cursor-progress" x-data="wirechatAttachments('media')"
            :title="$mediaAccept === '' ? __('wirechat::chat.recording.unavailable') : null"
            :class="$mediaAccept === '' ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'">

            @if ($mediaAccept === '')
                <x-wirechat::input dusk="media-upload-input" type="file" disabled class="sr-only" />
            @else
                <x-wirechat::input dusk="media-upload-input" wire:loading.attr="disabled"
                    wire:target="sendMessage"
                    ::disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                    multiple
                    accept="{{ $mediaAccept }}"
                    class="sr-only peer" />
            @endif

            <div @class([
                'w-full flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500',
                'hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer' => $mediaAccept !== '',
            ])>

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
