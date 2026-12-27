{{-- A full-window dialog of the chat itself: no browser fullscreen, so no browser notice. --}}
@if ($viewer)
    @include('wirechat::livewire.scripts')
    <div x-data="wirechatMediaViewer(@js($viewer))" wire:ignore data-wc-resume-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}" wire:key="wc-viewer-{{ $conversation->getKey() }}-{{ $canDownload ? 'download' : 'view' }}-{{ app()->getLocale() }}" data-wc-media>
        <dialog x-ref="dialog" class="wc-viewer" aria-label="{{ __('wirechat::media.title') }}" dusk="media-viewer"
            x-on:close="closed()" x-on:keydown="key($event)" x-on:click="hideMenu()" x-on:contextmenu="openMenu($event)">
            <div class="wc-viewer-bar">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold" x-text="sender()" dusk="viewer-sender"></p>
                    <p class="truncate text-xs text-white/70" x-text="time()" dusk="viewer-time"></p>
                </div>
                <span class="text-xs tabular-nums text-white/70" x-text="position()" dusk="viewer-position"></span>
                @if ($canDownload)
                    <a class="wc-viewer-button" x-bind:href="src()" x-bind:download="name()" aria-label="{{ __('wirechat::media.download') }}" title="{{ __('wirechat::media.download') }}">
                        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" /></svg>
                    </a>
                @endif
                <button type="button" class="wc-viewer-button" x-show="canShowInChat()" x-on:click="showInChat()" dusk="viewer-show-in-chat"
                    aria-label="{{ __('wirechat::chat.search.show_in_chat') }}" title="{{ __('wirechat::chat.search.show_in_chat') }}">
                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                </button>
                <button type="button" class="wc-viewer-button" x-on:click="close()" autofocus aria-label="{{ __('wirechat::media.close') }}" dusk="viewer-close">
                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18" /></svg>
                </button>
            </div>

            <div class="wc-viewer-stage" x-on:pointerdown="swipeStart($event)" x-on:pointerup="swipeEnd($event)" x-on:click.self="close()">
                <img x-show="showsPhoto()" x-bind:src="photo()" x-bind:alt="caption()" draggable="false" dusk="viewer-photo">
                <video x-ref="video" x-show="showsVideo()" playsinline disablepictureinpicture disableremoteplayback draggable="false" dusk="viewer-video"></video>

                {{-- The viewer's own controls, over the video. --}}
                <div x-data="wirechatPlayer" data-wc-attach x-show="showsVideo()" class="wc-controls" x-bind:data-idle="idle" x-bind:data-duration="item()?.duration || ''" dusk="viewer-controls">
                    <button type="button" class="wc-controls-surface" tabindex="-1" aria-hidden="true" x-on:click="tap()"></button>
                    <button type="button" class="wc-controls-centre" x-show="!failed" x-on:click="togglePlayback()" tabindex="-1" aria-hidden="true" dusk="viewer-centre">
                        <x-wirechat::player-icons />
                    </button>
                    <p x-cloak x-show="failed" role="alert" class="absolute inset-x-4 top-1/2 text-center text-sm"><x-wirechat::glyph name="warning" />{{ __('wirechat::chat.labels.video_unsupported') }}</p>
                    <div class="wc-controls-bar" x-show="!failed">
                        <input type="range" class="wc-seek" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                            x-bind:style="progressStyle()" aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()" dusk="viewer-seek">
                        <button type="button" class="wc-viewer-button" x-on:click="togglePlayback()" dusk="viewer-play"
                            aria-label="{{ __('wirechat::chat.accessibility.play') }}"
                            x-bind:aria-label="playing ? @js(__('wirechat::chat.accessibility.pause')) : @js(__('wirechat::chat.accessibility.play'))">
                            <x-wirechat::player-icons />
                        </button>
                        <span class="text-xs tabular-nums" x-text="timeLabel()" dusk="viewer-player-time"></span>
                        <span class="flex-1"></span>
                        <button type="button" class="wc-viewer-button" x-on:click="toggleMute()" aria-label="{{ __('wirechat::chat.accessibility.mute') }}"
                            x-bind:aria-pressed="muted.toString()" dusk="viewer-mute">
                            <svg x-show="!muted" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4zM15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13" /></svg>
                            <svg x-cloak x-show="muted" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H3v6h3l5 4zM16 9l6 6M22 9l-6 6" /></svg>
                        </button>
                        <input type="range" class="wc-volume" min="0" max="1" step="0.05" x-bind:value="shownVolume()" x-on:input="setVolume($event)" aria-label="{{ __('wirechat::media.volume') }}">
                        <button type="button" class="wc-viewer-button text-sm font-semibold" x-on:click="cycleRate()" aria-label="{{ __('wirechat::media.speed') }}" dusk="viewer-rate"><span x-text="rateLabel()">1x</span></button>
                    </div>
                </div>
                <x-wirechat::error-state size="inline" icon="warning" x-cloak x-show="failed" role="alert" :text="__('wirechat::media.error')" class="wc-error-on-media wc-error-bare">
                    <x-wirechat::button variant="plain" icon="x" x-on:click="close()" class="wc-error-action">{{ __('wirechat::chat.accessibility.close') }}</x-wirechat::button>
                </x-wirechat::error-state>

                <button type="button" class="wc-viewer-button wc-viewer-previous z-10" x-show="hasPrevious()" x-on:click="previous()" aria-label="{{ __('wirechat::media.previous') }}" dusk="viewer-previous">
                    <svg aria-hidden="true" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7" /></svg>
                </button>
                <button type="button" class="wc-viewer-button wc-viewer-next z-10" x-show="hasNext()" x-on:click="next()" aria-label="{{ __('wirechat::media.next') }}" dusk="viewer-next">
                    <svg aria-hidden="true" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7" /></svg>
                </button>
            </div>

            <div class="wc-viewer-caption" x-show="caption()" dusk="viewer-caption" tabindex="0">
                <p dir="auto" x-text="caption()"></p>
            </div>
            @if ($canDownload)
            {{-- The viewer's own menu, in place of the browser's. --}}
            <div x-cloak x-show="menu" x-bind:style="menuStyle()" class="wc-viewer-menu" role="menu" dusk="viewer-menu">
                    <a role="menuitem" x-bind:href="src()" x-bind:download="name()"><x-wirechat::glyph name="download" />{{ __('wirechat::media.download') }}</a>
                <button type="button" role="menuitem" x-on:click="close()"><x-wirechat::glyph name="x" />{{ __('wirechat::media.close') }}</button>
            </div>
            @endif
        </dialog>
    </div>
@endif
