<footer class="wc-shadow-top shrink-0 h-auto relative sticky bottom-0 mt-auto">

    @include('wirechat::livewire.chat.partials.footer-notice')

    <div
        @if ($canCompose)
            id="{{ $this->wirechatElementId('chat-footer') }}"
            x-data="wirechatComposer($el, @js($uploadOptions))"
            data-wc-composer
            @if ($hasEmojiPicker || $hasMediaUploads)
                data-wc-emoji-labels='@json($emojiPickerI18n, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE)'
            @endif
            x-on:wc-drop="acceptDrop($event)"
            x-on:paste="pasteFiles($event)"
            x-on:wc-reply-chosen.window="onReplyChosen($event)"
            class="px-3 md:px-1 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)] border-t border-zinc-200/80 dark:border-zinc-700/60 z-50 flex flex-col items-center w-full mx-auto"
        @else
            hidden
        @endif
    >

        @if ($canCompose && $hasEmojiPicker)
            @include('wirechat::livewire.chat.partials.emoji-picker', ['emojiLabelsInFooter' => true])
        @endif

        @if ($canCompose && $hasMediaUploads)
            @include('wirechat::livewire.chat.partials.photo-editor', ['emojiLabelsInFooter' => true])
        @endif

        <section
            @if ($canCompose && $recorderOptions)
                x-data="wirechatRecorder(@js($recorderOptions))"
                x-on:keydown.escape="dismiss($event)"
            @endif
            class="  sm:px-4 py-2   z-50     flex flex-col gap-2 items-center  w-full mx-auto">

            {{-- Keep this boundary unconditional, including when posting is disabled. --}}
            {{-- Uploads and the reply wait, out of sight, while a message is edited. --}}
            <div @class(['contents' => $editingMessageId === null, 'hidden' => $editingMessageId !== null])>
                @island(name: 'composer-previews', always: true)
                    @if ($this->showComposerPreviews($onlyPreviews ?? false))
                        @include('wirechat::livewire.chat.partials.previews')
                    @endif
                @endisland
            </div>

            @if ($canCompose)
                @include('wirechat::livewire.chat.partials.activity')
                @error('body')
                    <x-wirechat::field-error id="wc-body-error-{{ $this->getId() }}" class="w-full">{{ $message }}</x-wirechat::field-error>
                @enderror
                @if ($recorderOptions)
                    @include('wirechat::livewire.chat.partials.recorder')
                @endif
                <div x-cloak x-show="transfer.field" class="flex w-full items-center gap-2">
                    <progress max="100" :value="transfer.progress"
                        aria-label="{{ __('wirechat::chat.accessibility.attach') }}" class="min-w-0 flex-1"></progress>
                    <x-wirechat::button variant="plain" dusk="cancel-upload" x-on:click="cancelTransfer()" aria-label="{{ __('wirechat::media.cancel_upload') }}" title="{{ __('wirechat::media.cancel_upload') }}"
                        class="grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-400 dark:hover:bg-zinc-800">
                        <x-wirechat::glyph name="x" bare class="size-4" stroke="2" />
                    </x-wirechat::button>
                </div>
                @include('wirechat::livewire.chat.partials.resend-status')
                @include('wirechat::livewire.chat.partials.draft-form')
                @if ($editingMessageId !== null)
                    @include('wirechat::livewire.chat.partials.edit-form')
                @endif
            @endif
        </section>
    </div>
</footer>
