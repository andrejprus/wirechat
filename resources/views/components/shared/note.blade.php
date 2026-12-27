{{-- The chat's own round player of a video message; "item" is the Alpine variable. A tap plays with sound. --}}
<div x-data="wirechatPlayer" x-init="length = item.duration || 0" data-wc-media {{ $attributes->class('wc-note') }}>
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
