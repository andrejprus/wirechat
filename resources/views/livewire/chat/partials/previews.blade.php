@foreach (['files', 'files.*', 'media', 'media.*'] as $field)
    @error($field)
        <p role="alert" class="w-full text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
@endforeach

{{-- Media preview section --}}
<section x-show="$wire.media.length>0 ||$wire.files.length>0" x-cloak
    class="  flex flex-col w-full gap-3" wire:loading.class="animate-pulse" wire:target="sendMessage">

    @if ($media && $this->panel()->hasMediaAttachments())
        <div x-data="$wire.$js.wirechatAttachments('media', transfer)">
            <section
                class="flex overflow-x-scroll items-center w-full col-span-12 p-2 gap-5"
                style=" scrollbar-width: none; -ms-overflow-style: none;">

                {{-- Loop through media for preview --}}
                @foreach ($media as $key => $mediaItem)
                    @if (str()->startsWith($mediaItem->getMimeType(), 'image/'))
                        <div class="relative h-24 sm:h-36 aspect-4/3 " wire:key="media-{{ $mediaItem->getFilename() }}">
                            {{-- Delete image --}}
                            <x-wirechat::upload-remove :upload="$mediaItem" class="dark:text-gray-50" />
                            @if ($mediaItem->isPreviewable())
                                <img class="h-full w-full  rounded-lg object-scale-down"
                                    src="{{ $mediaItem->temporaryUrl() }}" alt="{{ $mediaItem->getClientOriginalName() }}">
                            @else
                                <p class="max-w-48 truncate p-2 text-gray-600 dark:text-gray-100 text-sm">{{ $mediaItem->getClientOriginalName() }}</p>
                            @endif

                        </div>
                    @endif

                    {{-- Attachemnt is Video/ --}}
                    @if (str()->startsWith($mediaItem->getMimeType(), 'video/'))
                        <div class="relative h-24 sm:h-36 " wire:key="media-{{ $mediaItem->getFilename() }}">
                            <x-wirechat::upload-remove :upload="$mediaItem" class="dark:text-gray-50" />
                            @if ($mediaItem->isPreviewable())
                                <video src="{{ $mediaItem->temporaryUrl() }}" preload="metadata" playsinline
                                    class="block h-full max-w-full rounded-lg object-contain">
                                    {{ __('wirechat::chat.labels.video_unsupported') }}
                                </video>
                            @else
                                <p class="max-w-48 truncate p-2 text-gray-600 dark:text-gray-100 text-sm">{{ $mediaItem->getClientOriginalName() }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach

                <label wire:loading.class="cursor-progress"
                    class="shrink-0 cursor-pointer relative w-16 h-14 rounded-lg has-focus-visible:ring-2 has-focus-visible:ring-primary-500  bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)]   hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]  flex text-center justify-center ">
                    <input wire:loading.attr="disabled"
                        :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file" multiple aria-label="{{ __('wirechat::chat.accessibility.add_media') }}"
                           accept="{{ collect($this->panel()->getMediaMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"
                           class="sr-only">
                    <span class="m-auto ">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="w-7 h-7 text-gray-600 dark:text-gray-100">
                            <path fill-rule="evenodd"
                                d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z"
                                clip-rule="evenodd" />
                        </svg>

                    </span>
                </label>

            </section>
        </div>

    @endif
    {{-- ----------------------- --}}
    {{-- Files preview section --}}
    @if ($files && $this->panel()->hasFileAttachments())
        <section x-data="$wire.$js.wirechatAttachments('files', transfer)"
            class="flex overflow-x-scroll items-center w-full col-span-12 p-2 gap-5"
            style=" scrollbar-width: none; -ms-overflow-style: none;">

            {{-- Loop through files for preview --}}
            @foreach ($files as $key => $file)
                <div class="relative shrink-0" wire:key="file-{{ $file->getFilename() }}">
                    {{-- Delete file button --}}
                    <x-wirechat::upload-remove :upload="$file" icon-class="dark:text-white dark:hover:text-red-500 hover:text-red-500 transition-colors" />

                    {{-- File details --}}
                    <div
                        class="flex items-center group overflow-hidden bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]   hover:border-[var(--wc-light-primary)] dark:hover:border-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] rounded-xl">
                        <span class=" p-2">
                            {{-- document svg:HI --}}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                fill="currentColor" class="w-8 h-8 text-gray-500 dark:text-gray-100">
                                <path
                                    d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0 0 16.5 9h-1.875a1.875 1.875 0 0 1-1.875-1.875V5.25A3.75 3.75 0 0 0 9 1.5H5.625Z" />
                                <path
                                    d="M12.971 1.816A5.23 5.23 0 0 1 14.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 0 1 3.434 1.279 9.768 9.768 0 0 0-6.963-6.963Z" />
                            </svg>
                        </span>

                        <p class="max-w-48 truncate p-2 text-gray-600 dark:text-gray-100 text-sm">
                            {{ $file->getClientOriginalName() }}
                        </p>
                    </div>
                </div>
            @endforeach

            {{-- Add more files --}}

            <label wire:loading.class="cursor-progress"
                class="cursor-pointer shrink-0 relative w-16 self-stretch rounded-lg has-focus-visible:ring-2 has-focus-visible:ring-primary-500 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]   hover:border-[var(--wc-light-primary)] dark:hover:border-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)]  transition-colors   flex text-center justify-center  ">
                <input wire:loading.attr="disabled"
                    :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file" multiple aria-label="{{ __('wirechat::chat.accessibility.add_files') }}"
                       accept="{{ collect($this->panel()->getFileMimes())->map(fn($ext) => '.' . $ext)->implode(',') }}"

                       class="sr-only">
                <span class="  m-auto">

                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                        class="w-6 h-6 dark:text-gray-50">
                        <path fill-rule="evenodd"
                            d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z"
                            clip-rule="evenodd" />
                    </svg>

                </span>
            </label>

        </section>
    @endif
</section>

{{-- Replying to --}}
@if ($replyMessage != null)
    <section class="p-px py-1 w-full col-span-12">
        <div class="flex justify-between items-center dark:text-white">
            <h6 class="text-sm">
                    {{ $replyMessage?->ownedBy($this->auth) ? __('wirechat::chat.labels.replying_to_yourself'): __('wirechat::chat.labels.replying_to',['participant'=>$replyMessage->sendable?->wirechat_name])  }}
            </h6>
            <button type="button" aria-label="{{ __('wirechat::chat.accessibility.cancel_reply') }}"
                wire:loading.attr="disabled" wire:target="removeReply"
                @click="footer.querySelector('textarea[name=message]')?.focus({ preventScroll: true }); $wire.removeReply()"
                class="disabled:cursor-progress">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Message being replied to --}}
        <p class="truncate text-sm text-gray-500 dark:text-gray-200 max-w-md">
            {{ $replyMessage->body != '' ? $replyMessage->body : ($replyMessage->hasAttachment() ? __('wirechat::chat.labels.attachment') : '') }}
        </p>

    </section>
@endif
