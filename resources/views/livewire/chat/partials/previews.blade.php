@foreach (['files', 'files.*', 'media', 'media.*'] as $field)
    @error($field)
        <p role="alert" class="w-full text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
@endforeach

@if ($media && $this->panel()->hasMediaUploads())
    <section x-data="wirechatAttachments('media')" data-wc-media-strip
        wire:loading.class="animate-pulse" wire:target="sendMessage"
        x-on:pointerdown="dragStart($event)" x-on:click.capture="afterDrag($event)" data-moved="{{ __('wirechat::chat.reorder.moved') }}"
        class="wc-scrollbar-hide flex w-full items-center gap-5 overflow-x-scroll p-2">
        @foreach ($media as $mediaItem)
            <div class="relative h-24 shrink-0 select-none sm:h-36" wire:key="media-{{ $mediaItem->getFilename() }}"
                data-wc-upload="{{ $mediaItem->getFilename() }}" data-wc-upload-name="{{ $mediaItem->getClientOriginalName() }}">
                <x-wirechat::upload-remove :upload="$mediaItem" class="dark:text-zinc-50" />
                @switch($mediaItem->isPreviewable() ? str($mediaItem->getMimeType())->before('/')->toString() : null)
                    @case('image')
                        <img class="aspect-4/3 h-full cursor-pointer rounded-lg object-scale-down" draggable="false"
                            role="button" tabindex="0" data-wc-view-src="{{ $mediaItem->temporaryUrl() }}" data-wc-view-kind="photo"
                            src="{{ $mediaItem->temporaryUrl() }}" alt="{{ $mediaItem->getClientOriginalName() }}">
                        @break
                    @case('video')
                        {{-- The keyed upload owns this player. Keep its loaded frame while the viewer URL refreshes. --}}
                        <video wire:ignore data-wc-media-src="{{ $mediaItem->temporaryUrl() }}" x-bind:src="$el.dataset.wcMediaSrc" preload="metadata" playsinline
                            draggable="false" disablepictureinpicture disableremoteplayback
                            class="pointer-events-none block h-full max-w-full rounded-lg object-contain">
                            {{ __('wirechat::chat.labels.video_unsupported') }}
                        </video>
                        <button type="button" data-wc-view-src="{{ $mediaItem->temporaryUrl() }}" aria-label="{{ __('wirechat::media.open_video') }}"
                            class="absolute inset-0 cursor-pointer rounded-lg focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"></button>
                        @break
                    @default
                        <p class="max-w-48 truncate p-2 text-sm text-zinc-600 dark:text-zinc-100">{{ $mediaItem->getClientOriginalName() }}</p>
                @endswitch
                @if (count($media) > 1)
                    <span class="pointer-events-none absolute inset-x-1 bottom-1 z-10 flex justify-between">
                        <x-wirechat::upload-move :upload="$mediaItem" :by="-1" :disabled="$loop->first" />
                        <x-wirechat::upload-move :upload="$mediaItem" :by="1" :disabled="$loop->last" />
                    </span>
                @endif
            </div>
        @endforeach

        <span data-wc-moved role="status" wire:ignore class="sr-only"></span>

        <label wire:loading.class="cursor-progress" wire:target="sendMessage,_finishUpload,_removeUpload"
            class="shrink-0 cursor-pointer relative w-16 h-14 rounded-lg has-focus-visible:ring-2 has-focus-visible:ring-primary-500 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)] hover:bg-[var(--wc-light-primary)] dark:hover:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] flex text-center justify-center">
            <input wire:loading.attr="disabled" wire:target="sendMessage,_finishUpload,_removeUpload"
                :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file" multiple aria-label="{{ __('wirechat::chat.accessibility.add_media') }}"
                accept="{{ collect($this->panel()->getMediaUploadMimes())->map(fn ($ext) => '.'.$ext)->implode(',') }}"
                class="sr-only">
            <span class="m-auto">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                    class="w-7 h-7 text-gray-600 dark:text-gray-100">
                    <path fill-rule="evenodd"
                        d="M1.5 6a2.25 2.25 0 0 1 2.25-2.25h16.5A2.25 2.25 0 0 1 22.5 6v12a2.25 2.25 0 0 1-2.25 2.25H3.75A2.25 2.25 0 0 1 1.5 18V6ZM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0 0 21 18v-1.94l-2.69-2.689a1.5 1.5 0 0 0-2.12 0l-.88.879.97.97a.75.75 0 1 1-1.06 1.06l-5.16-5.159a1.5 1.5 0 0 0-2.12 0L3 16.061Zm10.125-7.81a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Z"
                        clip-rule="evenodd" />
                </svg>
            </span>
        </label>
    </section>
    @if ($this->panel()->hasPhotoCompression())
        <fieldset class="flex w-full flex-wrap items-center gap-x-4 gap-y-1 px-2 text-sm text-zinc-700 dark:text-zinc-200" :disabled="!!transfer.field || sending">
            <label class="flex cursor-pointer items-center gap-2 py-1">
                <input type="checkbox" dusk="compress-photos" :checked="compression.on" x-on:change="setCompression('on', $event.target.checked)"
                    class="rounded border-zinc-300 text-primary-600 focus:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-800">
                <span>{{ __('wirechat::media.compress') }}</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2 py-1" x-show="compression.on">
                <input type="checkbox" dusk="hd-photos" :checked="compression.hd" x-on:change="setCompression('hd', $event.target.checked)"
                    class="rounded border-zinc-300 text-primary-600 focus:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-800">
                <span>{{ __('wirechat::media.hd') }}</span>
            </label>
        </fieldset>
    @endif
@elseif ($media)
    @include('wirechat::livewire.chat.partials.unavailable-uploads', ['field' => 'media', 'uploads' => $media])
@endif

@if ($files && $this->panel()->hasFileAttachments())
    <section x-data="wirechatAttachments('files')"
        wire:loading.class="animate-pulse" wire:target="sendMessage"
        x-on:pointerdown="dragStart($event)" x-on:click.capture="afterDrag($event)" data-moved="{{ __('wirechat::chat.reorder.moved') }}"
        class="wc-scrollbar-hide flex w-full items-center gap-5 overflow-x-scroll p-2">
        @foreach ($files as $file)
            <div class="relative shrink-0 select-none" wire:key="file-{{ $file->getFilename() }}"
                data-wc-upload="{{ $file->getFilename() }}" data-wc-upload-name="{{ $file->getClientOriginalName() }}">
                <x-wirechat::upload-remove :upload="$file" icon-class="dark:text-white dark:hover:text-red-500 hover:text-red-500 transition-colors" />

                <div
                    class="flex items-center group overflow-hidden bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] hover:border-[var(--wc-light-primary)] dark:hover:border-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] rounded-xl">
                    <span class="p-2">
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

                    @if (count($files) > 1)
                        <span class="flex gap-1 pe-2">
                            <x-wirechat::upload-move :upload="$file" :by="-1" :disabled="$loop->first" />
                            <x-wirechat::upload-move :upload="$file" :by="1" :disabled="$loop->last" />
                        </span>
                    @endif
                </div>
            </div>
        @endforeach

        <span data-wc-moved role="status" wire:ignore class="sr-only"></span>

        {{-- Add more files --}}
        <label wire:loading.class="cursor-progress" wire:target="sendMessage,_finishUpload,_removeUpload"
            class="cursor-pointer shrink-0 relative w-16 self-stretch rounded-lg has-focus-visible:ring-2 has-focus-visible:ring-primary-500 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] hover:border-[var(--wc-light-primary)] dark:hover:border-[var(--wc-dark-primary)] border border-[var(--wc-light-secondary)] dark:border-[var(--wc-dark-secondary)] transition-colors flex text-center justify-center">
            <input wire:loading.attr="disabled" wire:target="sendMessage,_finishUpload,_removeUpload"
                :disabled="!!transfer.field || sending" @change="handleFileSelect($event)" type="file" multiple aria-label="{{ __('wirechat::chat.accessibility.add_files') }}"
                accept="{{ collect($this->panel()->getFileMimes())->map(fn ($ext) => '.'.$ext)->implode(',') }}"
                class="sr-only">
            <span class="m-auto">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                    class="w-6 h-6 dark:text-gray-50">
                    <path fill-rule="evenodd"
                        d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z"
                        clip-rule="evenodd" />
                </svg>
            </span>
        </label>
    </section>
@elseif ($files)
    @include('wirechat::livewire.chat.partials.unavailable-uploads', ['field' => 'files', 'uploads' => $files])
@endif

@if ($replyMessage)
    <section class="flex w-full items-center gap-3 px-px py-1 dark:text-white">
        @if ($replyPhoto)
            <img dusk="reply-photo-preview" width="96" height="96" src="{{ $replyPhoto }}" draggable="false"
                role="button" tabindex="0" data-wc-view="{{ $replyMessage->attachment->getKey() }}"
                alt="{{ $replyMessage->attachment->original_name ?: __('wirechat::media.open_photo') }}"
                class="size-24 shrink-0 cursor-pointer rounded-lg object-cover">
        @elseif ($replyVideo)
            <span class="relative shrink-0">
                {{-- The media fragment makes the browser draw the first frame. --}}
                <video dusk="reply-video-preview" width="96" height="96" data-wc-media-src="{{ $replyVideo }}#t=0.1"
                    wire:ignore wire:key="reply-video-{{ $replyMessage->getKey() }}-{{ $replyMessage->attachment->getKey() }}"
                    x-bind:src="$el.dataset.wcMediaSrc" muted playsinline
                    preload="metadata" tabindex="-1" draggable="false" disablepictureinpicture disableremoteplayback
                    aria-label="{{ $replyMessage->attachment->original_name ?: __('wirechat::chat.labels.attachment') }}"
                    class="pointer-events-none block size-24 rounded-lg bg-black object-cover"></video>
                <span aria-hidden="true" class="pointer-events-none absolute inset-0 grid place-items-center">
                    <span class="grid size-8 place-items-center rounded-full bg-black/60 text-white">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="size-4"><path d="M8 5v14l11-7z" /></svg>
                    </span>
                </span>
                <button type="button" data-wc-view="{{ $replyMessage->attachment->getKey() }}" aria-label="{{ __('wirechat::media.open_video') }}"
                    class="absolute inset-0 cursor-pointer rounded-lg focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"></button>
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <h6 class="truncate text-sm font-medium">
                {{ $replyMessage->ownedBy($this->auth)
                    ? __('wirechat::chat.labels.replying_to_yourself')
                    : __('wirechat::chat.labels.replying_to', ['participant' => $replyMessage->sendable?->wirechat_name]) }}
            </h6>
            @if (($replyQuote['id'] ?? null) === $replyMessage->getKey())
                <p dusk="reply-quote-preview" class="line-clamp-2 max-w-md border-s-2 border-primary-500 ps-2 text-sm whitespace-pre-wrap wrap-anywhere text-zinc-500 dark:text-zinc-300">{{ $replyQuote['text'] }}</p>
            @elseif (filled($replyMessage->body) || ! ($replyPhoto || $replyVideo))
                <p class="max-w-md truncate text-sm text-zinc-500 dark:text-zinc-300">
                    {{ filled($replyMessage->body) ? $replyMessage->body : $replyLabel }}
                </p>
            @endif
        </div>
        <button type="button" aria-label="{{ __('wirechat::chat.accessibility.cancel_reply') }}"
            wire:loading.attr="disabled" wire:target="removeReply" @click="cancelReply()"
            class="grid size-10 shrink-0 place-items-center rounded-full hover:bg-zinc-100 disabled:cursor-progress dark:hover:bg-zinc-800">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                stroke-width="2" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </section>
@endif
