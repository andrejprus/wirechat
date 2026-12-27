{{-- What was shared in the chat, for its info panel. --}}
@if ($this->panel()->hasMessageSearch())
    @include('wirechat::livewire.scripts')
    <section x-data="wirechatSharedMedia" wire:ignore data-url="{{ route('wirechat.search.'.$this->panel()->getId().'.chat', ['conversation' => $conversation->getKey()], false) }}"
        dusk="shared-media" wire:key="wc-shared-{{ $conversation->getKey() }}" class="w-full bg-[var(--wc-light-primary)] pt-1 dark:bg-[var(--wc-dark-secondary)]">
        <h4 class="px-7 pt-2 text-sm font-semibold">{{ __('wirechat::chat.search.shared') }}</h4>
        <div class="sticky top-14 z-10 flex gap-1 overflow-x-auto border-b border-zinc-200 bg-[var(--wc-light-primary)] px-4 dark:border-zinc-700 dark:bg-[var(--wc-dark-secondary)]" role="tablist">
            @foreach (['media', 'files', 'links', 'music', 'voice', 'gif'] as $kind)
                <button type="button" role="tab" dusk="shared-tab-{{ $kind }}" data-kind="{{ $kind }}" x-on:click="select($el.dataset.kind)" x-bind:aria-selected="(tab === $el.dataset.kind).toString()"
                    class="min-h-11 shrink-0 cursor-pointer border-b-2 border-transparent px-3 text-sm text-zinc-600 aria-selected:border-primary-500 aria-selected:font-semibold aria-selected:text-zinc-900 dark:text-zinc-400 dark:aria-selected:text-white"><x-wirechat::glyph :name="$kind" />{{ __('wirechat::chat.search.'.$kind) }}</button>
            @endforeach
        </div>

        <div x-show="tab === 'files' || tab === 'music'" x-cloak class="px-3 pt-2">
            <input type="search" x-model="q" x-on:input="typed()" maxlength="100" dusk="shared-file-search"
                placeholder="{{ __('wirechat::chat.search.file_name') }}" aria-label="{{ __('wirechat::chat.search.file_name') }}"
                class="min-h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-base text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
        </div>

        <p x-show="!loading && !items.length" x-cloak class="p-6 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.search.none') }}</p>

        <template x-if="tab === 'media' || tab === 'gif'">
            <div>
                <template x-for="group in months" :key="group.month">
                    <div>
                        <h5 class="px-3 py-2 text-xs font-semibold capitalize text-zinc-500 dark:text-zinc-400" x-text="group.month"></h5>
                        <div class="grid grid-cols-3 gap-0.5">
                            <template x-for="item in group.items" :key="item.id">
                                <button type="button" dusk="shared-thumb" x-on:click="view(item)" x-bind:aria-label="item.name"
                                    class="relative aspect-square cursor-pointer overflow-hidden bg-zinc-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 dark:bg-zinc-800">
                                    <img x-show="item.thumb" x-bind:src="item.thumb || ''" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                                    <template x-if="item.kind === 'video'">
                                        <span><video x-bind:src="item.url + '#t=0.1'" muted playsinline preload="metadata" tabindex="-1" class="pointer-events-none absolute inset-0 size-full object-cover"></video>
                                            <span class="absolute bottom-1 start-1 rounded bg-black/60 px-1 text-xs tabular-nums text-white"><span aria-hidden="true">&#9654;</span> <span x-text="item.length || ''"></span></span></span>
                                    </template>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="tab !== 'media' && tab !== 'gif'">
            <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="item in items" :key="item.id">
                    <li dusk="shared-row" class="flex flex-col gap-1 px-4 py-2">
                        <div class="flex min-w-0 items-center gap-3">
                            <span x-show="item.attachment && tab === 'files'" aria-hidden="true" x-text="item.extension"
                                class="wc-gradient grid size-10 shrink-0 place-items-center overflow-hidden rounded-lg bg-primary-600 text-[10px] font-semibold uppercase text-white"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium" x-show="item.name && tab !== 'voice'" x-text="item.name"></p>
                                <template x-for="link in (tab === 'links' ? item.links : [])" :key="link.url">
                                    <a x-bind:href="link.url" x-text="link.label" target="_blank" rel="noopener noreferrer nofollow" dusk="shared-link" class="block truncate text-sm text-primary-600 underline dark:text-primary-400"></a>
                                </template>
                                <p x-show="tab === 'links'" class="truncate text-sm text-zinc-600 dark:text-zinc-300" x-text="item.text"></p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400" x-text="[item.length, item.sender, item.time, item.size].filter(Boolean).join(' · ')"></p>
                            </div>
                            <a x-show="item.url && tab !== 'links' && $el.dataset.download" x-bind:href="item.url" x-bind:download="item.name" data-download="{{ $this->panel()->hasDownloadAttachmentAction() ? '1' : '' }}"
                                aria-label="{{ __('wirechat::chat.search.download') }}" title="{{ __('wirechat::chat.search.download') }}" class="grid size-10 shrink-0 place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">&#8595;</a>
                            <button type="button" dusk="shared-show" x-on:click="showInChat(item)" aria-label="{{ __('wirechat::chat.search.show_in_chat') }}" title="{{ __('wirechat::chat.search.show_in_chat') }}"
                                class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800"><svg aria-hidden="true" class="size-5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 5l6 6-6 6M20 11H10a6 6 0 0 0-6 6v2" /></svg></button>
                        </div>
                        <template x-if="item.kind === 'voice' || item.kind === 'music'">
                            {{-- The stored length shows before anything is loaded; the browser's controls would say 0:00. --}}
                            <div x-data="wirechatPlayer" x-init="length = item.duration || 0" data-wc-media dusk="shared-player" class="flex w-full items-center gap-2">
                                <audio x-ref="media" x-bind:preload="item.duration ? 'none' : 'metadata'" x-bind:src="item.url"
                                    x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onEnded()" x-on:timeupdate="onTime()"
                                    x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"></audio>
                                <button type="button" x-on:click="togglePlayback()" dusk="shared-play" class="wc-gradient grid size-10 shrink-0 cursor-pointer place-items-center rounded-full bg-primary-600 text-white"
                                    aria-label="{{ __('wirechat::chat.accessibility.play') }}"
                                    x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))">
                                    <svg x-show="!playing" aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z" /></svg>
                                    <svg x-show="playing" x-cloak aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h4v14H7zM13 5h4v14h-4z" /></svg>
                                </button>
                                <input type="range" class="min-w-0 flex-1 accent-primary-600" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                                    aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()">
                                <span x-show="!failed" x-text="timeLabel()" dusk="shared-time" class="shrink-0 text-xs tabular-nums text-zinc-500 dark:text-zinc-400"></span>
                                <span x-cloak x-show="failed" role="alert" class="shrink-0 text-xs text-red-600">{{ __('wirechat::chat.recording.audio_unsupported') }}</span>
                            </div>
                        </template>
                        <template x-if="item.kind === 'video-message'">
                            {{-- The chat's own round player: a tap plays with sound. --}}
                            <div x-data="wirechatPlayer" x-init="length = item.duration || 0" data-wc-media class="wc-note">
                                <div class="wc-note-frame">
                                    <video x-ref="media" x-bind:src="item.url + '#t=0.001'" preload="metadata" playsinline muted
                                        x-on:play="onPlay()" x-on:pause="onPause()" x-on:ended="onNoteEnded()" x-on:timeupdate="onTime()" x-on:volumechange="onVolume()"
                                        x-on:loadedmetadata="onMetadata()" x-on:durationchange="onMetadata()" x-on:error="onError()"
                                        draggable="false" disablepictureinpicture disableremoteplayback></video>
                                    <button type="button" x-on:click="toggleSound()" dusk="shared-note" class="wc-note-toggle"
                                        aria-label="{{ __('wirechat::chat.accessibility.play') }}"
                                        x-bind:aria-label="sounding() ? @js(__('wirechat::chat.accessibility.mute')) : @js(__('wirechat::chat.accessibility.play'))"></button>
                                    <span class="wc-note-time"><span x-text="noteLabel()"></span></span>
                                </div>
                            </div>
                        </template>
                    </li>
                </template>
            </ul>
        </template>
        <div x-ref="more" class="h-6"></div>
    </section>
@endif
