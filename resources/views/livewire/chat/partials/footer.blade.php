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
                    <button
                        type="button"
                        wire:click="dismissMessageRequest"
                        class="inline-flex items-center justify-center rounded-full border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        {{ __('wirechat::chat.message_request.actions.dismiss.label') }}
                    </button>

                    <button
                        type="button"
                        wire:click="acceptMessageRequest"
                        class="inline-flex items-center justify-center rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                    >
                        {{ __('wirechat::chat.message_request.actions.accept.label') }}
                    </button>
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
                    <p id="wc-body-error-{{ $this->getId() }}" role="alert" class="w-full text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                @if ($recorderOptions)
                    @include('wirechat::livewire.chat.partials.recorder')
                @endif
                <div x-cloak x-show="transfer.field" class="flex w-full items-center gap-2">
                    <progress max="100" :value="transfer.progress"
                        aria-label="{{ __('wirechat::chat.accessibility.attach') }}" class="min-w-0 flex-1"></progress>
                    <button type="button" dusk="cancel-upload" x-on:click="cancelTransfer()" aria-label="{{ __('wirechat::media.cancel_upload') }}" title="{{ __('wirechat::media.cancel_upload') }}"
                        class="grid size-8 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-500 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-zinc-400 dark:hover:bg-zinc-800">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    </button>
                </div>
                <form x-data="wirechatDraft()"
                    data-wc-draft-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}" data-wc-draft-chat="{{ $conversation->getKey() }}"
                    @submit.prevent="sendDraft()"
                    method="POST" autocapitalize="off" @class(['relative flex  items-center col-span-12 w-full  gap-2 gap-5'])>
                    @csrf

                    <input type="hidden" autocomplete="false">

                    @if ($conversation->isGroup())
                        {{-- Filled by the browser while an @name is typed. --}}
                        <ul x-data="wirechatMentions" wire:ignore wire:key="mentions" x-cloak x-show="open.length" x-bind:id="listId" role="listbox" dusk="mention-list"
                            aria-label="{{ __('wirechat::chat.mentions.label') }}"
                            class="wc-shadow-raised absolute inset-x-2 bottom-full z-50 mb-1 max-h-56 overflow-y-auto rounded-xl border border-zinc-200 bg-white py-1 sm:inset-x-6 sm:max-w-sm dark:border-zinc-700 dark:bg-zinc-800">
                            <template x-for="(member, index) in open" :key="member.id">
                                <li role="option" x-bind:id="optionId(index)" x-bind:aria-selected="index === active" x-text="member.name"
                                    x-on:mousedown.prevent x-on:click="pick(index)" x-on:mousemove="active = index"
                                    x-bind:class="index === active && 'bg-zinc-100 dark:bg-zinc-700'"
                                    class="cursor-pointer truncate px-4 py-2 text-sm text-zinc-900 dark:text-zinc-100"></li>
                            </template>
                        </ul>
                    @endif

                    @if ($hasEmojiPicker)
                    <div class="w-10 hidden sm:flex max-w-fit  items-center">
                        <button wire:loading.attr="disabled" type="button" dusk="emoji-trigger-button" aria-label="{{ __('wirechat::chat.accessibility.emoji') }}" aria-expanded="false" x-bind:aria-expanded="openEmojiPicker.toString()"
                                x-on:keydown.escape.stop=" openEmojiPicker=false"
                            @click="toggleEmojiPicker()" data-emoji-button
                            class="cursor-pointer hover:scale-105 transition-transform disabled:cursor-progress rounded-full p-px dark:border-gray-700">
                            <svg x-bind:style="openEmojiPicker && { color: 'var(--wc-brand-primary)' }"
                                viewBox="0 0 24 24" height="24" width="24"
                                preserveAspectRatio="xMidYMid meet"
                                class="w-7 h-7 text-gray-600 dark:text-gray-300 srtoke-[1.3] dark:stroke-[1.2]"
                                aria-hidden="true" version="1.1" x="0px" y="0px" enable-background="new 0 0 24 24">
                                                                <path fill="currentColor"
                                    d="M9.153,11.603c0.795,0,1.439-0.879,1.439-1.962S9.948,7.679,9.153,7.679 S7.714,8.558,7.714,9.641S8.358,11.603,9.153,11.603z M5.949,12.965c-0.026-0.307-0.131,5.218,6.063,5.551 c6.066-0.25,6.066-5.551,6.066-5.551C12,14.381,5.949,12.965,5.949,12.965z M17.312,14.073c0,0-0.669,1.959-5.051,1.959 c-3.505,0-5.388-1.164-5.607-1.959C6.654,14.073,12.566,15.128,17.312,14.073z M11.804,1.011c-6.195,0-10.826,5.022-10.826,11.217 s4.826,10.761,11.021,10.761S23.02,18.423,23.02,12.228C23.021,6.033,17.999,1.011,11.804,1.011z M12,21.354 c-5.273,0-9.381-3.886-9.381-9.159s3.942-9.548,9.215-9.548s9.548,4.275,9.548,9.548C21.381,17.467,17.273,21.354,12,21.354z  M15.108,11.603c0.795,0,1.439-0.879,1.439-1.962s-0.644-1.962-1.439-1.962s-1.439,0.879-1.439,1.962S14.313,11.603,15.108,11.603z">
                                </path>
                            </svg>
                        </button>
                    </div>
                    @endif

                    @if ($this->panel()->hasFileAttachments() || $this->panel()->hasMediaUploads())
                        <div x-show="!$wire.media.length && !$wire.files.length" x-cloak>
                            <x-wirechat::popover position="top" popoverOffset="70">

                                <x-slot name="trigger" wire:loading.attr="disabled" aria-label="{{ __('wirechat::chat.accessibility.attach') }}">
                                    <span dusk="upload-trigger-button">

                                        <svg class="size-6 w-7 h-7 text-gray-600 dark:text-white/60"
                                            xmlns="http://www.w3.org/2000/svg" width="36" height="36"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"
                                            stroke-linecap="round" stroke-linejoin="round" class="ai ai-Attach">
                                            <path
                                                d="M6 7.91V16a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V6a4 4 0 0 0-4-4v0a4 4 0 0 0-4 4v9.182a2 2 0 0 0 2 2v0a2 2 0 0 0 2-2V8" />
                                        </svg>

                                    </span>

                                </x-slot>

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
                            </x-wirechat::popover>
                        </div>
                    @endif

                    <div @class(['relative flex min-w-0 w-full items-center rounded-[1.5rem] px-1 bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-primary)] ring-primary-500/40 focus-within:ring-2'])>
                        <textarea @focus-input-field.window="focusDraft($event)" autocomplete="off" wire:model="body" x-ref="body"
                            @if ($errors->has('body')) aria-invalid="true" aria-describedby="wc-body-error-{{ $this->getId() }}" @endif
                            id="{{ $this->wirechatElementId('chat-input-field') }}" autofocus aria-label="{{ __('wirechat::chat.accessibility.message') }}"
                            type="text" name="message" placeholder="{{ __('wirechat::chat.inputs.message.placeholder') }}" maxlength="{{ $this->panel()->getMaxMessageLength() }}" rows="1"
                            @input="resizeDraft()"
                            @keydown.enter="sendOnEnter($event)"
                            class="wc-textarea bg-inherit dark:bg-inherit w-full disabled:cursor-progress resize-none h-auto max-h-20  sm:max-h-72 flex grow border-0 outline-0 focus:border-0 focus:ring-0 focus:shadow-none hover:ring-0 rounded-[1.5rem] px-3 pe-5 py-2.5 text-[15px] leading-5 dark:text-white bg-none dark:bg-inherit  focus:outline-hidden   "></textarea>

                        {{-- The clock of a message on its way. It lies over the field, so nothing moves. --}}
                        <p wire:loading.flex wire:target="sendMessage" class="pointer-events-none absolute end-2 bottom-1 text-zinc-500 dark:text-zinc-400" style="display: none" role="status" dusk="message_sending">
                            <svg viewBox="0 0 12 12" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" aria-hidden="true"><circle cx="6" cy="6" r="4.8"/><path d="M6 3.4V6l1.8 1"/></svg>
                            <span class="sr-only">{{ __('wirechat::presence.receipts.sending') }}</span>
                        </p>
                    </div>

                    @if ($recorderOptions)
                        <div class="flex shrink-0 items-center gap-1">
                            @if ($recorderOptions['voice'])
                                <button type="button" dusk="record-voice-button" @if ($voiceRefused ?? false)
                                    aria-disabled="true" data-message="{{ __('wirechat::privacy.voice_refused') }}" x-on:click="$dispatch('wirechat-toast', { type: 'warning', message: $el.dataset.message })"
                                    aria-label="{{ __('wirechat::privacy.voice_refused') }}" title="{{ __('wirechat::privacy.voice_refused') }}"
                                @else
                                    x-on:click="openRecorder('voice')" x-bind:disabled="busy()"
                                    aria-label="{{ __('wirechat::chat.recording.record_voice') }}" title="{{ __('wirechat::chat.recording.record_voice') }}"
                                @endif
                                    class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="9" y="3" width="6" height="11" rx="3" /><path d="M5 11a7 7 0 0 0 14 0M12 18v3" />
                                    </svg>
                                </button>
                            @endif
                            @if ($recorderOptions['video'])
                                <button type="button" dusk="record-video-button" @if ($voiceRefused ?? false)
                                    aria-disabled="true" data-message="{{ __('wirechat::privacy.voice_refused') }}" x-on:click="$dispatch('wirechat-toast', { type: 'warning', message: $el.dataset.message })"
                                    aria-label="{{ __('wirechat::privacy.voice_refused') }}" title="{{ __('wirechat::privacy.voice_refused') }}"
                                @else
                                    x-on:click="openRecorder('video')" x-bind:disabled="busy()"
                                    aria-label="{{ __('wirechat::chat.recording.record_video') }}" title="{{ __('wirechat::chat.recording.record_video') }}"
                                @endif
                                    class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-default disabled:opacity-40 aria-disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="6" width="12" height="12" rx="2" /><path d="m15 10 6-3v10l-6-3" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    @endif

                    <div x-cloak @class(['flex shrink-0 justify-end items-center gap-2']) @if(! $this->panel()->hasHeart()) x-show="hasDraftContent()" @endif>

                        {{--  Submit button --}}

                            <div class="flex justify-center items-center">

                            <button
                                x-show="hasDraftContent()"
                                :disabled="!!transfer.field || sending" type="submit"
                                id="{{ $this->wirechatElementId('sendMessageButton') }}" aria-label="{{ __('wirechat::chat.accessibility.send') }}" class="grid size-10 place-items-center rounded-full bg-(--primary-600) cursor-pointer transition hover:brightness-110 ml-auto disabled:cursor-progress outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">

                                <svg class="size-4.5 text-white  dark:text-gray-200" xmlns="http://www.w3.org/2000/svg"
                                    width="36" height="36" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.9" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path
                                        d="M9.912 12H4L2.023 4.135A.662.662 0 0 1 2 3.995c-.022-.721.772-1.221 1.46-.891L22 12 3.46 20.896c-.68.327-1.464-.159-1.46-.867a.66.66 0 0 1 .033-.186L3.5 15" />
                                </svg>

                            </button>
                            </div>

                               {{-- send Like button --}}
                            @if($this->panel()->hasHeart())
                                <button
                                    x-show="!hasDraftContent()"
                                    :disabled="!!transfer.field || sending" wire:loading.attr="disabled" wire:target="sendLike" wire:click='sendLike()'
                                    dusk="heart-button" aria-label="{{ __('wirechat::chat.accessibility.send_like') }}"
                                    type="button" class="hover:scale-105 cursor-pointer group disabled:cursor-progress">

                                    <!-- outlined heart -->
                                    <span class=" group-hover:hidden">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor"
                                            class="size-7 text-gray-600 dark:text-white/90 stroke-[1.4] dark:stroke-[1.4]">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                                        </svg>
                                    </span>
                                    <!--  filled heart -->
                                    <span class="hidden group-hover:block " x-bounce>
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                            class="size-7   text-red-500">
                                            <path
                                                d="m11.645 20.91-.007-.003-.022-.012a15.247 15.247 0 0 1-.383-.218 25.18 25.18 0 0 1-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0 1 12 5.052 5.5 5.5 0 0 1 16.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 0 1-4.244 3.17 15.247 15.247 0 0 1-.383.219l-.022.012-.007.004-.003.001a.752.752 0 0 1-.704 0l-.003-.001Z" />
                                        </svg>
                                    </span>

                                </button>
                            @endif

                    </div>

                </form>
            @endif
        </section>
    </div>
</footer>
