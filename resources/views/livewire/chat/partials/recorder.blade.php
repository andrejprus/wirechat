{{-- The recording stays in the browser until Send. Livewire leaves this panel alone. --}}
{{-- No box of its own: while idle it must not take a gap above the input. --}}
<div wire:ignore class="contents">
    <x-wirechat::input x-ref="capture" type="file" accept="video/*" capture="environment" x-on:change="captured($event)" class="hidden" dusk="video-capture-input" tabindex="-1" aria-hidden="true" />

    <x-wirechat::field-error x-cloak x-show="error" class="w-full py-1" dusk="recorder-error">
        <span x-text="error"></span>
    </x-wirechat::field-error>

    <div x-cloak x-show="busy()" dusk="recorder" role="group" aria-label="{{ __('wirechat::chat.recording.recorder') }}"
        class="wc-shadow flex w-full flex-col gap-2 rounded-2xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800">

        <div class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
            <span x-show="stage === 'recording'" aria-hidden="true" class="size-2.5 animate-pulse rounded-full bg-red-600"></span>
            <span role="status" aria-live="polite">
                <span x-show="stage === 'starting'">{{ __('wirechat::chat.recording.starting') }}</span>
                <span x-show="stage === 'recording'">{{ __('wirechat::chat.recording.recording') }}</span>
                <span x-show="stage === 'paused'">{{ __('wirechat::chat.recording.paused') }}</span>
                <span x-show="stage === 'sending'">{{ __('wirechat::chat.recording.sending') }}</span>
            </span>
            <span x-text="timeLabel()" class="ml-auto tabular-nums" dusk="recorder-time"></span>
        </div>

        <canvas data-wc-wave x-show="metering && (stage === 'recording' || stage === 'paused')" aria-hidden="true" dusk="recorder-wave"
            class="h-9 w-full text-primary-600 dark:text-primary-400"></canvas>

        <video data-wc-live x-show="live()" muted autoplay playsinline aria-label="{{ __('wirechat::chat.recording.live_preview') }}"
            class="aspect-video max-h-56 w-full -scale-x-100 rounded-xl bg-black object-contain"></video>

        <div x-show="stage === 'ready' && kind === 'video'" class="grid gap-2 sm:grid-cols-2">
            <x-wirechat::label class="flex flex-col gap-1 text-xs text-zinc-600 dark:text-zinc-400">
                {{ __('wirechat::chat.recording.camera_label') }}
                <x-wirechat::select x-model="camera" x-on:change="chooseDevice('camera', $event)" class="wc-gradient-surface w-full rounded-lg border-zinc-200 bg-white text-sm text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <template x-for="device in cameras" :key="device.id">
                        <option :value="device.id" x-text="device.label"></option>
                    </template>
                </x-wirechat::select>
            </x-wirechat::label>
            <x-wirechat::label class="flex flex-col gap-1 text-xs text-zinc-600 dark:text-zinc-400">
                {{ __('wirechat::chat.recording.microphone_label') }}
                <x-wirechat::select x-model="microphone" x-on:change="chooseDevice('microphone', $event)" class="wc-gradient-surface w-full rounded-lg border-zinc-200 bg-white text-sm text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <template x-for="device in microphones" :key="device.id">
                        <option :value="device.id" x-text="device.label"></option>
                    </template>
                </x-wirechat::select>
            </x-wirechat::label>
        </div>

        <div data-wc-media x-show="stage === 'preview' || stage === 'sending'">
            <template x-if="previewUrl && kind === 'voice'">
                <x-wirechat::audio-player preview x-init="length = length || seconds" :label="__('wirechat::chat.recording.preview')" x-on:play.capture="onPreviewPlay($event)" class="mx-auto" />
            </template>
            <template x-if="previewUrl && kind === 'video'">
                <div class="contents" data-preview-label="{{ __('wirechat::chat.recording.preview') }}" data-play-label="{{ __('wirechat::chat.accessibility.play') }}"
                    x-init="mountVideoPreview($el)" x-on:play.capture="onPreviewPlay($event)">{{ __('wirechat::chat.labels.video_unsupported') }}</div>
            </template>
        </div>

        <progress x-show="stage === 'sending'" max="100" :value="progress" aria-label="{{ __('wirechat::chat.recording.sending') }}" class="w-full"></progress>

        <div x-show="confirming" role="alertdialog" aria-labelledby="wc-recorder-question-{{ $this->getId() }}" class="flex flex-wrap items-center justify-end gap-2 text-sm" dusk="recorder-confirm">
            <p id="wc-recorder-question-{{ $this->getId() }}" class="mr-auto px-1 text-zinc-700 dark:text-zinc-200">{{ __('wirechat::chat.recording.delete_question') }}</p>
            <x-wirechat::button variant="plain" data-wc-keep x-on:click="keepRecording()" dusk="recorder-keep" class="rounded-full border border-zinc-300 px-3 py-1.5 text-zinc-700 outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-700" icon="check">{{ __('wirechat::chat.recording.keep') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-on:click="discard()" dusk="recorder-delete-confirm" class="wc-gradient rounded-full bg-red-600 px-4 py-1.5 font-medium text-white outline-hidden hover:bg-red-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2" icon="trash">{{ __('wirechat::chat.recording.delete') }}</x-wirechat::button>
        </div>

        <div x-show="!confirming" class="flex flex-wrap items-center justify-end gap-2 text-sm">
            <x-wirechat::button variant="plain" data-wc-delete x-on:click="askDelete()" dusk="recorder-delete" class="mr-auto rounded-full px-3 py-1.5 text-red-600 outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-red-400 dark:hover:bg-zinc-700" icon="trash">{{ __('wirechat::chat.recording.delete') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'ready'" x-on:click="record()" dusk="recorder-start" class="wc-gradient rounded-full bg-red-600 px-4 py-1.5 font-medium text-white outline-hidden hover:bg-red-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2" icon="record">{{ __('wirechat::chat.recording.start') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'recording'" x-on:click="pause()" dusk="recorder-pause" class="rounded-full border border-zinc-300 px-3 py-1.5 text-zinc-700 outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-700" icon="pause">{{ __('wirechat::chat.recording.pause') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'paused'" x-on:click="resume()" dusk="recorder-resume" class="rounded-full border border-zinc-300 px-3 py-1.5 text-zinc-700 outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-700" icon="play">{{ __('wirechat::chat.recording.resume') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'recording' || stage === 'paused'" x-on:click="stop()" dusk="recorder-stop" class="rounded-full bg-zinc-900 px-4 py-1.5 font-medium text-white outline-hidden hover:bg-zinc-700 focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200" icon="stop">{{ __('wirechat::chat.recording.stop') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'preview'" x-on:click="retake()" dusk="recorder-retake" class="rounded-full border border-zinc-300 px-3 py-1.5 text-zinc-700 outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-700" icon="reset">{{ __('wirechat::chat.recording.retake') }}</x-wirechat::button>
            <x-wirechat::button variant="plain" x-show="stage === 'preview'" x-on:click="send()" dusk="recorder-send" class="wc-gradient rounded-full bg-primary-600 px-4 py-1.5 font-medium text-white outline-hidden hover:bg-primary-700 focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"><x-wirechat::glyph name="send" :mirror="true" />{{ __('wirechat::chat.recording.send') }}</x-wirechat::button>
        </div>
    </div>
</div>
