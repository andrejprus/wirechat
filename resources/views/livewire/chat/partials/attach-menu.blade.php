{{-- content --}}
<div class="grid gap-2 w-full ">

    {{-- Upload Files --}}
    @if ($this->panel()->hasFileAttachments())
        <label wire:loading.class="cursor-progress" x-data="wirechatAttachments('files')"
            class="cursor-pointer">
            <input wire:loading.attr="disabled" wire:target="sendMessage"
                dusk="file-upload-input"
                :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                multiple

                   accept="{{ collect($this->panel()->getFileMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"

                   class="sr-only peer">

            <div
                class="w-full  flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer">

                <span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                        fill="currentColor" class="bi bi-folder-fill w-6 h-6 text-wc-brand"
                        viewBox="0 0 16 16">
                        <path
                            d="M9.828 3h3.982a2 2 0 0 1 1.992 2.181l-.637 7A2 2 0 0 1 13.174 14H2.825a2 2 0 0 1-1.991-1.819l-.637-7a2 2 0 0 1 .342-1.31L.5 3a2 2 0 0 1 2-2h3.672a2 2 0 0 1 1.414.586l.828.828A2 2 0 0 0 9.828 3m-8.322.12q.322-.119.684-.12h5.396l-.707-.707A1 1 0 0 0 6.172 2H2.5a1 1 0 0 0-1 .981z" />
                    </svg>
                </span>

                <span class=" dark:text-white">
                   @lang('wirechat::chat.actions.upload_file.label')
                </span>
            </div>
        </label>
    @endif

    {{-- Upload Media --}}
    @if ($this->panel()->hasMediaUploads())
        <label wire:loading.class="cursor-progress" x-data="wirechatAttachments('media')"
            class="cursor-pointer">

            {{-- Trigger image upload --}}
            <input dusk="media-upload-input" wire:loading.attr="disabled"
                wire:target="sendMessage"
                :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file"
                multiple
                   accept="{{ collect($this->panel()->getMediaUploadMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"

                   class="sr-only peer">

            <div
                class="w-full flex items-center gap-3 px-1.5 py-2 rounded-md peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] cursor-pointer">

                <span class="">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                        fill="currentColor" class="w-6 h-6 text-wc-brand">
                        <path fill-rule="evenodd"
                            d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z"
                            clip-rule="evenodd" />
                    </svg>
                </span>

                <span class=" dark:text-white">
                   @lang('wirechat::chat.actions.upload_media.label')
                </span>
            </div>
        </label>
    @endif

</div>
