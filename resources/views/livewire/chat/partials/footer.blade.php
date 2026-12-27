<footer class="wc-shadow-top shrink-0 h-auto relative   sticky bottom-0 mt-auto">

    @if ($canRespondToMessageRequest)
        <div class="border-t border-zinc-200 bg-zinc-50 px-4 py-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ __('wirechat::chat.message_request.labels.heading') }}
                    </h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('wirechat::chat.message_request.labels.description') }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <x-wirechat::button
                        variant="plain"
                        wire:click="dismissMessageRequest"
                        class="inline-flex items-center justify-center rounded-full border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                        icon="x"
                    >
                        {{ __('wirechat::chat.message_request.actions.dismiss.label') }}
                    </x-wirechat::button>

                    <x-wirechat::button
                        variant="plain"
                        wire:click="acceptMessageRequest"
                        class="inline-flex items-center justify-center rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                        icon="check"
                    >
                        {{ __('wirechat::chat.message_request.actions.accept.label') }}
                    </x-wirechat::button>
                </div>
            </div>
        </div>
    @elseif (! $canCompose && $conversation->isGroup())
        <div
            class="dark:bg-[var(--wc-dark-secondary)]  bg-[var(--wc-light-secondary)] w-full text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4 ">
            {{ __('wirechat::chat.labels.only_admins_can_send') }}
        </div>
    @elseif (! $canCompose && $selfReadOnly)
        <div dusk="self-read-only"
            class="dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] w-full px-4 text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4">
            {{ __('wirechat::chat.labels.self_read_only') }}
        </div>
    @elseif (! $canCompose)
        <div
            class="dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] w-full text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4">
            {{ __('wirechat::chat.messages.replies_unavailable') }}
        </div>
    @elseif ($hasPendingOutgoingMessageRequest)
        <div class="border-t border-b border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
            {{ __('wirechat::chat.message_request.labels.outgoing_notice') }}
        </div>
    @endif

    <div
        @if ($canCompose)
            id="{{ $this->wirechatElementId('chat-footer') }}"
            x-data="wirechatComposer($el, @js($uploadOptions))"
            data-wc-composer
            x-on:wc-drop="acceptDrop($event)"
            x-on:paste="pasteFiles($event)"
            class="px-3 md:px-1 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)] border-t border-zinc-200/80 dark:border-zinc-700/60 z-50 flex flex-col gap-3 items-center w-full mx-auto"
        @else
            hidden
        @endif
    >

        @if ($canCompose && $hasEmojiPicker)

        @if ($floatingEmojiPicker) @teleport('body') @endif

            <section wire:ignore  x-cloak x-show="openEmojiPicker"
                     @click.outside="openEmojiPicker=false"

                @if ($floatingEmojiPicker)
                 x-anchor.top.offset.20="footer.querySelector('[data-emoji-button]')"
                 x-transition:enter="transition ease-out duration-180 transform"
                 x-transition:enter-start="opacity-0 translate-y-4 scale-90"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-180 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-90"
                     dusk="floating-emojipicker"

                     @else
                x-transition:enter="transition  ease-out duration-180 transform"
                x-transition:enter-start=" translate-y-full" x-transition:enter-end=" translate-y-0"
                x-transition:leave="transition ease-in duration-180 transform" x-transition:leave-start=" translate-y-0"
                x-transition:leave-end="translate-y-full"
                     dusk="docked-emojipicker"
                @endif
                @class([
                        "max-w-lg h-[450px] xl:h-[520px] z-50 wc-shadow-raised  bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] rounded-xl"=>$floatingEmojiPicker,
                        "min-w-full  border-b  h-96 border-[var(--wc-light-primary)] dark:border-[var(--wc-dark-primary)] "=>!$floatingEmojiPicker,
                        "w-full flex hidden sm:flex  inset-x-auto py-2 sm:px-4 py-1.5  "])>

                {{-- A teleported picker can outlive the composer during a history or page swap. --}}
                <template x-if="$data.emojiPickerMounted === true">
                    <emoji-picker dusk="emoji-picker" @emoji-click="insertEmoji($event.detail.unicode)"
                        x-init="configureEmojiPicker($el, @js($emojiPickerI18n))"
                        data-source="{{ asset('vendor/wirechat/emoji/data.json') }}"
                        class="wc-emoji-picker flex h-full rounded-xl"></emoji-picker>
                </template>
            </section>

        @if ($floatingEmojiPicker) @endteleport @endif

        @endif

        <section
            @if ($canCompose && $recorderOptions)
                x-data="wirechatRecorder(@js($recorderOptions))"
                x-on:keydown.escape="dismiss($event)"
            @endif
            class="  sm:px-4 py-2   z-50     flex flex-col gap-2 items-center  w-full mx-auto">

            {{-- Keep this boundary unconditional, including when posting is disabled. --}}
            @island(name: 'composer-previews', always: true)
                @if ($this->showComposerPreviews($onlyPreviews ?? false))
                    @include('wirechat::livewire.chat.partials.previews')
                @endif
            @endisland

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
                <form x-data="wirechatDraft()"
                    data-wc-draft-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}" data-wc-draft-chat="{{ $conversation->getKey() }}"
                    @submit.prevent="sendDraft()"
                    method="POST" autocapitalize="off" @class(['relative flex  items-center col-span-12 w-full gap-[clamp(--spacing(1),calc(10%_-_--spacing(9)),--spacing(5))]'])>
                    @csrf

                    <x-wirechat::input type="hidden" autocomplete="false" />

                    @if ($conversation->isGroup())
                        @include('wirechat::livewire.chat.partials.mention-list', ['field' => 'mentionIds', 'class' => 'wc-shadow-raised absolute inset-x-2 bottom-full z-50 mb-1 sm:inset-x-6 sm:max-w-sm'])
                    @endif

                    @if ($hasEmojiPicker)
                    <div class="w-10 hidden sm:flex max-w-fit  items-center">
                        <x-wirechat::button variant="plain" wire:loading.attr="disabled" dusk="emoji-trigger-button" aria-label="{{ __('wirechat::chat.accessibility.emoji') }}" aria-expanded="false" x-bind:aria-expanded="openEmojiPicker.toString()"
                                x-on:keydown.escape.stop=" openEmojiPicker=false"
                            @click="toggleEmojiPicker()" data-emoji-button
                            class="cursor-pointer hover:scale-105 transition-transform disabled:cursor-progress rounded-full p-px dark:border-gray-700">
                            <x-wirechat::icons.emoji-face x-bind:style="openEmojiPicker && { color: 'var(--wc-brand-primary)' }"
                                class="w-7 h-7 text-gray-600 dark:text-gray-300 stroke-[1.3] dark:stroke-[1.2]" />
                        </x-wirechat::button>
                    </div>
                    @endif

                    @if ($this->panel()->hasFileAttachments() || $this->panel()->hasMediaUploads())
                        <div x-show="!$wire.media.length && !$wire.files.length" x-cloak>
                            @if ($hasSingleAttachmentKind)
                            <div class="wc-single-action" dusk="upload-trigger-button">
                                @include('wirechat::livewire.chat.partials.attach-menu')
                            </div>
                            @else
                            <x-wirechat::popover position="top" popoverOffset="70">

                                <x-slot name="trigger" wire:loading.attr="disabled" aria-label="{{ __('wirechat::chat.accessibility.attach') }}">
                                    <span dusk="upload-trigger-button">

                                        <x-wirechat::icons.paperclip class="size-6 w-7 h-7 text-gray-600 dark:text-white/60" />

                                    </span>

                                </x-slot>

                                @include('wirechat::livewire.chat.partials.attach-menu')
                            </x-wirechat::popover>
                            @endif
                        </div>
                    @endif

                    <div @class(['relative flex min-w-0 w-full items-center rounded-[1.5rem] px-1 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)] ring-primary-500/40 focus-within:ring-2'])>
                        <x-wirechat::textarea @focus-input-field.window="focusDraft($event)" autocomplete="off" wire:model="body" x-ref="body"
                            :aria-invalid="$errors->has('body') ? 'true' : null" :aria-describedby="$errors->has('body') ? 'wc-body-error-'.$this->getId() : null"
                            id="{{ $this->wirechatElementId('chat-input-field') }}" autofocus aria-label="{{ __('wirechat::chat.accessibility.message') }}"
                            type="text" name="message" placeholder="{{ __('wirechat::chat.inputs.message.placeholder') }}" maxlength="{{ $this->panel()->getMaxMessageLength() }}" rows="1"
                            @input="resizeDraft()"
                            @keydown.enter="sendOnEnter($event)"
                            class="wc-textarea bg-inherit dark:bg-inherit w-full disabled:cursor-progress resize-none h-auto max-h-20  sm:max-h-72 flex grow border-0 outline-0 focus:border-0 focus:ring-0 focus:shadow-none hover:ring-0 rounded-[1.5rem] px-3 pe-5 py-2.5 text-[15px] leading-5 dark:text-white bg-none dark:bg-inherit  focus:outline-hidden   "></x-wirechat::textarea>

                        {{-- The clock of a message on its way. It lies over the field, so nothing moves. --}}
                        <p wire:loading.flex wire:target="sendMessage" class="pointer-events-none absolute end-2 bottom-1 text-zinc-500 dark:text-zinc-400" style="display: none" role="status" dusk="message_sending">
                            <x-wirechat::icons.sending-clock />
                            <span class="sr-only">{{ __('wirechat::presence.receipts.sending') }}</span>
                        </p>
                    </div>

                    @if ($recorderOptions)
                        <div class="flex shrink-0 items-center gap-1">
                            @if ($recorderOptions['voice'])
                                @if ($voiceRefused ?? false)
                                    <x-wirechat::button variant="plain" dusk="record-voice-button"
                                        aria-disabled="true" data-message="{{ __('wirechat::privacy.voice_refused') }}" x-on:click="$dispatch('wirechat-toast', { type: 'warning', message: $el.dataset.message })"
                                        aria-label="{{ __('wirechat::privacy.voice_refused') }}" title="{{ __('wirechat::privacy.voice_refused') }}"
                                        class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                        <x-wirechat::icons.microphone class="size-6" />
                                    </x-wirechat::button>
                                @else
                                    <x-wirechat::button variant="plain" dusk="record-voice-button"
                                        x-on:click="openRecorder('voice')" x-bind:disabled="busy()"
                                        aria-label="{{ __('wirechat::chat.recording.record_voice') }}" title="{{ __('wirechat::chat.recording.record_voice') }}"
                                        class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                        <x-wirechat::icons.microphone class="size-6" />
                                    </x-wirechat::button>
                                @endif
                            @endif
                            @if ($recorderOptions['video'])
                                @if ($voiceRefused ?? false)
                                    <x-wirechat::button variant="plain" dusk="record-video-button"
                                        aria-disabled="true" data-message="{{ __('wirechat::privacy.voice_refused') }}" x-on:click="$dispatch('wirechat-toast', { type: 'warning', message: $el.dataset.message })"
                                        aria-label="{{ __('wirechat::privacy.voice_refused') }}" title="{{ __('wirechat::privacy.voice_refused') }}"
                                        class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                        <x-wirechat::icons.video-camera class="size-6" />
                                    </x-wirechat::button>
                                @else
                                    <x-wirechat::button variant="plain" dusk="record-video-button"
                                        x-on:click="openRecorder('video')" x-bind:disabled="busy()"
                                        aria-label="{{ __('wirechat::chat.recording.record_video') }}" title="{{ __('wirechat::chat.recording.record_video') }}"
                                        class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                        <x-wirechat::icons.video-camera class="size-6" />
                                    </x-wirechat::button>
                                @endif
                            @endif
                        </div>
                    @endif

                    <div x-cloak @class(['flex shrink-0 justify-end items-center gap-2']) @if(! $this->panel()->hasHeart()) x-show="hasDraftContent()" @endif>

                        {{--  Submit button --}}

                            <div class="flex justify-center items-center">

                            <x-wirechat::button
                                variant="plain"
                                x-show="hasDraftContent()"
                                ::disabled="!!transfer.field || sending" type="submit"
                                id="{{ $this->wirechatElementId('sendMessageButton') }}" aria-label="{{ __('wirechat::chat.accessibility.send') }}" class="grid size-10 place-items-center rounded-full bg-(--primary-600) cursor-pointer transition hover:brightness-110 ml-auto disabled:cursor-progress outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">

                                <x-wirechat::icons.send-arrow class="size-4.5 text-white  dark:text-gray-200" />

                            </x-wirechat::button>
                            </div>

                               {{-- send Like button --}}
                            @if($this->panel()->hasHeart())
                                <x-wirechat::button
                                    variant="plain"
                                    x-show="!hasDraftContent()"
                                    ::disabled="!!transfer.field || sending" wire:loading.attr="disabled" wire:target="sendLike" wire:click='sendLike()'
                                    dusk="heart-button" aria-label="{{ __('wirechat::chat.accessibility.send_like') }}"
                                    class="hover:scale-105 cursor-pointer group disabled:cursor-progress">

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
            @endif
        </section>
    </div>
</footer>
