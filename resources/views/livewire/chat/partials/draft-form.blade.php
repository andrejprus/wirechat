@if ($this->panel()->hasMessageSplitting())
    <p x-data="wirechatSplitCounter" x-show="visible" x-cloak x-text="text" x-bind:data-over="over ? 'true' : 'false'" role="status" dusk="split_counter"
        data-limit="{{ $this->panel()->getMaxMessageLength() }}" data-parts="{{ $this->panel()->getMaxMessageParts() }}"
        data-labels="{{ $splitLabels }}" data-too-long="{{ __('wirechat::splitting.too_long', ['max' => $this->panel()->getMaxMessageParts()]) }}"
        @class(['wc-split-counter col-span-12', 'hidden' => $editingMessageId !== null])></p>
@endif

{{-- The composer of a new message or a reply. Hidden, not removed, while a message is edited. --}}
<form x-data="wirechatDraft()" data-wc-compose-row
    data-wc-draft-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}" data-wc-draft-chat="{{ $conversation->getKey() }}" data-wc-draft-marked="{{ $this->authParticipant?->drafted_at ? 1 : 0 }}"
    @submit.prevent="sendDraft()"
    method="POST" autocapitalize="off" @class(['relative items-center col-span-12 w-full gap-[clamp(--spacing(1),calc(10%_-_--spacing(9)),--spacing(5))]', 'flex' => $editingMessageId === null, 'hidden' => $editingMessageId !== null])>
    @csrf

    <x-wirechat::input type="hidden" autocomplete="false" />

    @if ($conversation->isGroup())
        @include('wirechat::livewire.chat.partials.mention-list', ['field' => 'mentionIds', 'class' => 'wc-shadow-raised absolute inset-x-2 bottom-full z-50 mb-1 sm:inset-x-6 sm:max-w-sm'])
    @endif

    @if ($hasEmojiPicker)
        @include('wirechat::livewire.chat.partials.emoji-button', ['dusk' => 'emoji-trigger-button'])
    @endif

    @if ($this->panel()->hasFileAttachments() || $this->panel()->hasMediaUploads())
        <div x-show="!$wire.media.length && !$wire.files.length" x-cloak>
            @if ($hasSingleAttachmentKind)
            <div class="wc-single-action" dusk="upload-trigger-button">
                @include('wirechat::livewire.chat.partials.attach-menu')
            </div>
            @else
            <x-wirechat::popover position="top" popoverOffset="70">

                <x-slot name="trigger" class="wc-compose-action" wire:loading.attr="disabled" aria-label="{{ __('wirechat::chat.accessibility.attach') }}">
                    <span dusk="upload-trigger-button">

                        <x-wirechat::icons.paperclip class="size-6 w-7 h-7 text-gray-600 dark:text-white/60" />

                    </span>

                </x-slot>

                @include('wirechat::livewire.chat.partials.attach-menu')
            </x-wirechat::popover>
            @endif
        </div>
    @endif

    <div data-wc-compose-field class="relative flex min-w-0 w-full items-center rounded-[1.5rem] px-1 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)] ring-primary-500/40 focus-within:ring-2">
        <x-wirechat::textarea @focus-input-field.window="focusDraft($event)" autocomplete="off" wire:model="body" x-ref="body"
            :aria-invalid="$errors->has('body') ? 'true' : null" :aria-describedby="$errors->has('body') ? 'wc-body-error-'.$this->getId() : null"
            id="{{ $this->wirechatElementId('chat-input-field') }}" autofocus aria-label="{{ __('wirechat::chat.accessibility.message') }}"
            type="text" name="message" placeholder="{{ __('wirechat::chat.inputs.message.placeholder') }}" :maxlength="$this->panel()->hasMessageSplitting() ? false : $this->panel()->getMaxMessageLength()" rows="1"
            @input="resizeDraft()"
            @keydown.enter="sendOnEnter($event)"
            @keydown.up="editOnArrowUp($event)" :data-wc-edit-last="$this->panel()->hasEditMessageAction() ? 'true' : false"
            class="wc-textarea bg-inherit dark:bg-inherit w-full disabled:cursor-progress resize-none h-auto max-h-20  sm:max-h-72 flex grow border-0 outline-0 focus:border-0 focus:ring-0 focus:shadow-none hover:ring-0 rounded-[1.5rem] px-3 pe-5 py-2.5 text-[15px] leading-5 dark:text-white bg-none focus:outline-hidden"></x-wirechat::textarea>

        {{-- The clock of a message on its way. It lies over the field, so nothing moves. --}}
        <p wire:loading.flex wire:target="sendMessage" class="pointer-events-none absolute end-2 bottom-1 text-zinc-500 dark:text-zinc-400" style="display: none" role="status" dusk="message_sending">
            <x-wirechat::icons.sending-clock />
            <span class="sr-only">{{ __('wirechat::presence.receipts.sending') }}</span>
        </p>
    </div>

    @if ($recorderOptions)
        <div class="wc-compose-recorders flex shrink-0 items-center gap-1">
            @if ($recorderOptions['voice'])
                <x-wirechat::record-button class="wc-compose-action" kind="voice" :refused="$voiceRefused ?? false">
                    <x-wirechat::icons.microphone class="size-6" />
                </x-wirechat::record-button>
            @endif
            @if ($recorderOptions['video'])
                <x-wirechat::record-button class="wc-compose-action" kind="video" :refused="$voiceRefused ?? false">
                    <x-wirechat::icons.video-camera class="size-6" />
                </x-wirechat::record-button>
            @endif
        </div>
    @endif

    <div x-cloak class="flex shrink-0 justify-end items-center gap-2" @if(! $this->panel()->hasHeart()) x-show="hasDraftContent()" @endif>

        {{--  Submit button --}}

            <div class="flex justify-center items-center">

            <x-wirechat::button
                variant="plain"
                x-show="hasDraftContent()"
                ::disabled="!!transfer.field || sending" type="submit"
                x-on:mousedown.prevent
                id="{{ $this->wirechatElementId('sendMessageButton') }}" aria-label="{{ __('wirechat::chat.accessibility.send') }}" class="wc-compose-action grid size-10 place-items-center rounded-full bg-(--primary-600) cursor-pointer transition hover:brightness-110 ml-auto disabled:cursor-progress outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">

                <x-wirechat::icons.send-arrow class="size-4.5 text-white dark:text-gray-200" />

            </x-wirechat::button>
            </div>

               {{-- send Like button --}}
            @if($this->panel()->hasHeart())
                <x-wirechat::button
                    variant="plain"
                    x-show="!hasDraftContent()"
                    ::disabled="!!transfer.field || sending" wire:loading.attr="disabled" wire:target="sendLike" wire:click='sendLike()'
                    dusk="heart-button" aria-label="{{ __('wirechat::chat.accessibility.send_like') }}"
                    class="wc-compose-action hover:scale-105 cursor-pointer group disabled:cursor-progress">

                    <!-- outlined heart -->
                    <span class=" group-hover:hidden">
                        <x-wirechat::icons.heart-outline class="size-7 text-gray-600 dark:text-white/90 stroke-[1.4] dark:stroke-[1.4]" />
                    </span>
                    <!--  filled heart -->
                    <span class="hidden group-hover:block " x-bounce>
                        <x-wirechat::icons.heart-solid class="size-7   text-red-500" />
                    </span>

                </x-wirechat::button>
            @endif

    </div>

</form>
