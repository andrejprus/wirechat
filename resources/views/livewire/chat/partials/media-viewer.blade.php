{{-- A full-window dialog of the chat itself: no browser fullscreen, so no browser notice. --}}
@if ($viewer)
    @include('wirechat::livewire.scripts')
    <div x-data="wirechatMediaViewer(@js($viewer))" wire:ignore data-wc-resume-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}" wire:key="wc-viewer-{{ $conversation->getKey() }}-{{ $canDownload ? 'download' : 'view' }}-{{ app()->getLocale() }}" data-wc-media>
        <x-wirechat::native-dialog :surface="false" x-ref="dialog" class="wc-viewer" aria-label="{{ __('wirechat::media.title') }}" dusk="media-viewer"
            x-on:close="closed()" x-on:keydown="key($event)" x-on:click="hideMenu()" x-on:contextmenu="openMenu($event)">
            <div class="wc-viewer-bar">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold" x-text="sender()" dusk="viewer-sender"></p>
                    <p class="truncate text-xs text-white/70" x-text="time()" dusk="viewer-time"></p>
                </div>
                <span class="text-xs tabular-nums text-white/70" x-text="position()" dusk="viewer-position"></span>
                @if ($canDownload)
                    <x-wirechat::link class="wc-viewer-button" x-bind:href="src()" x-bind:download="name()" aria-label="{{ __('wirechat::media.download') }}" title="{{ __('wirechat::media.download') }}">
                        <x-wirechat::icons.download-tray class="size-6" />
                    </x-wirechat::link>
                @endif
                <x-wirechat::button variant="plain" class="wc-viewer-button" x-show="canShowInChat()" x-on:click="showInChat()" dusk="viewer-show-in-chat"
                    aria-label="{{ __('wirechat::chat.search.show_in_chat') }}" title="{{ __('wirechat::chat.search.show_in_chat') }}">
                    <x-wirechat::icons.chat-bubble class="size-6" />
                </x-wirechat::button>
                <x-wirechat::button variant="plain" class="wc-viewer-button" x-on:click="close()" autofocus aria-label="{{ __('wirechat::media.close') }}" dusk="viewer-close">
                    <x-wirechat::glyph name="x" bare class="size-6" stroke="1.8" />
                </x-wirechat::button>
            </div>

            <div class="wc-viewer-stage" x-on:pointerdown="swipeStart($event)" x-on:pointerup="swipeEnd($event)" x-on:click.self="close()">
                <img x-show="showsPhoto()" x-bind:src="photo()" x-bind:alt="caption()" draggable="false" dusk="viewer-photo">
                <video x-ref="video" x-show="showsVideo()" playsinline disablepictureinpicture disableremoteplayback draggable="false" dusk="viewer-video"></video>

                {{-- The viewer's own controls, over the video. --}}
                <div x-data="wirechatPlayer" data-wc-attach x-show="showsVideo()" class="wc-controls" x-bind:data-idle="idle" x-bind:data-duration="item()?.duration || ''" dusk="viewer-controls">
                    <x-wirechat::button variant="plain" class="wc-controls-surface" tabindex="-1" aria-hidden="true" x-on:click="tap()"></x-wirechat::button>
                    <x-wirechat::button variant="plain" class="wc-controls-centre" x-show="!failed" x-on:click="togglePlayback()" tabindex="-1" aria-hidden="true" dusk="viewer-centre">
                        <x-wirechat::player-icons />
                    </x-wirechat::button>
                    <p x-cloak x-show="failed" role="alert" class="absolute inset-x-4 top-1/2 text-center text-sm"><x-wirechat::glyph name="warning" />{{ __('wirechat::chat.labels.video_unsupported') }}</p>
                    <div class="wc-controls-bar" x-show="!failed">
                        <x-wirechat::input type="range" class="wc-seek" min="0" step="0.1" x-bind:max="length || 1" x-bind:value="time" x-on:input="seek($event)"
                            x-bind:style="progressStyle()" aria-label="{{ __('wirechat::chat.recording.seek') }}" x-bind:aria-valuetext="timeLabel()" dusk="viewer-seek" />
                        <x-wirechat::button variant="plain" class="wc-viewer-button" x-on:click="togglePlayback()" dusk="viewer-play"
                            aria-label="{{ __('wirechat::chat.accessibility.play') }}"
                            data-pause="{{ __('wirechat::chat.accessibility.pause') }}" data-play="{{ __('wirechat::chat.accessibility.play') }}"
                            x-bind:aria-label="playing ? $el.dataset.pause : $el.dataset.play">
                            <x-wirechat::player-icons />
                        </x-wirechat::button>
                        <span class="text-xs tabular-nums" x-text="timeLabel()" dusk="viewer-player-time"></span>
                        <span class="flex-1"></span>
                        <x-wirechat::button variant="plain" class="wc-viewer-button" x-on:click="toggleMute()" aria-label="{{ __('wirechat::chat.accessibility.mute') }}"
                            x-bind:aria-pressed="muted.toString()" dusk="viewer-mute">
                            <x-wirechat::icons.speaker x-show="!muted" />
                            <x-wirechat::icons.speaker-muted x-cloak x-show="muted" />
                        </x-wirechat::button>
                        <x-wirechat::input type="range" class="wc-volume" min="0" max="1" step="0.05" x-bind:value="shownVolume()" x-on:input="setVolume($event)" aria-label="{{ __('wirechat::media.volume') }}" />
                        <x-wirechat::button variant="plain" class="wc-viewer-button text-sm font-semibold" x-on:click="cycleRate()" aria-label="{{ __('wirechat::media.speed') }}" dusk="viewer-rate"><span x-text="rateLabel()">1x</span></x-wirechat::button>
                    </div>
                </div>
                <x-wirechat::error-state size="inline" icon="warning" x-cloak x-show="failed" role="alert" :text="__('wirechat::media.error')" class="wc-error-on-media wc-error-bare">
                    <x-wirechat::button variant="plain" icon="x" x-on:click="close()" class="wc-error-action">{{ __('wirechat::chat.accessibility.close') }}</x-wirechat::button>
                </x-wirechat::error-state>

                <x-wirechat::button variant="plain" class="wc-viewer-button wc-viewer-previous z-10" x-show="hasPrevious()" x-on:click="previous()" aria-label="{{ __('wirechat::media.previous') }}" dusk="viewer-previous">
                    <x-wirechat::glyph name="previous" bare class="size-7" stroke="2" />
                </x-wirechat::button>
                <x-wirechat::button variant="plain" class="wc-viewer-button wc-viewer-next z-10" x-show="hasNext()" x-on:click="next()" aria-label="{{ __('wirechat::media.next') }}" dusk="viewer-next">
                    <x-wirechat::glyph name="next" bare class="size-7" stroke="2" />
                </x-wirechat::button>
            </div>

            <div class="wc-viewer-caption" x-show="caption() || tags()" dusk="viewer-caption" tabindex="0">
                <p dir="auto" x-show="tags()" x-text="tags()" class="font-semibold" dusk="viewer-tags"></p>
                <p dir="auto" x-text="caption()"></p>
            </div>
            @if ($canDownload)
            {{-- The viewer's own menu, in place of the browser's. --}}
            <div x-cloak x-show="menu" x-bind:style="menuStyle()" class="wc-viewer-menu wc-popup" role="menu" dusk="viewer-menu">
                    <x-wirechat::link role="menuitem" x-bind:href="src()" x-bind:download="name()" icon="download">{{ __('wirechat::media.download') }}</x-wirechat::link>
                <x-wirechat::button variant="plain" role="menuitem" x-on:click="close()" icon="x">{{ __('wirechat::media.close') }}</x-wirechat::button>
            </div>
            @endif
        </x-wirechat::native-dialog>
    </div>
@endif
