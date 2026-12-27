{{-- A full-window dialog of the chat itself: no browser fullscreen, so no browser notice. --}}
@if ($viewer)
    @include('wirechat::livewire.scripts')
    <div x-data="wirechatMediaViewer(@js($viewer))" wire:ignore wire:key="wc-viewer-{{ $conversation->getKey() }}-{{ $canDownload ? 'download' : 'view' }}-{{ app()->getLocale() }}" data-wc-media>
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
                <button type="button" class="wc-viewer-button" x-on:click="close()" autofocus aria-label="{{ __('wirechat::media.close') }}" dusk="viewer-close">
                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18" /></svg>
                </button>
            </div>

            <div class="wc-viewer-stage" x-on:pointerdown="swipeStart($event)" x-on:pointerup="swipeEnd($event)" x-on:click.self="close()">
                <img x-show="showsPhoto()" x-bind:src="photo()" x-bind:alt="caption()" draggable="false" dusk="viewer-photo">
                <video x-ref="video" x-show="showsVideo()" controls playsinline controlslist="nofullscreen noremoteplayback nodownload" disablepictureinpicture disableremoteplayback draggable="false" dusk="viewer-video"></video>
                <p x-cloak x-show="failed" role="alert" class="px-4 text-center text-sm">{{ __('wirechat::media.error') }}</p>

                <button type="button" class="wc-viewer-button wc-viewer-previous" x-show="hasPrevious()" x-on:click="previous()" aria-label="{{ __('wirechat::media.previous') }}" dusk="viewer-previous">
                    <svg aria-hidden="true" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7" /></svg>
                </button>
                <button type="button" class="wc-viewer-button wc-viewer-next" x-show="hasNext()" x-on:click="next()" aria-label="{{ __('wirechat::media.next') }}" dusk="viewer-next">
                    <svg aria-hidden="true" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7" /></svg>
                </button>
            </div>

            <div class="wc-viewer-caption" x-show="caption()" dusk="viewer-caption" tabindex="0">
                <p dir="auto" x-text="caption()"></p>
            </div>
            {{-- The viewer's own menu, in place of the browser's. --}}
            <div x-cloak x-show="menu" x-bind:style="menuStyle()" class="wc-viewer-menu" role="menu" dusk="viewer-menu">
                @if ($canDownload)
                    <a role="menuitem" x-bind:href="src()" x-bind:download="name()">{{ __('wirechat::media.download') }}</a>
                @endif
                <button type="button" role="menuitem" x-on:click="close()">{{ __('wirechat::media.close') }}</button>
            </div>
        </dialog>
    </div>
@endif
