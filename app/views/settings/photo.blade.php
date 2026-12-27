<div wire:ignore class="flex flex-col items-center gap-1 pt-1.5 text-center" role="group" aria-label="{{ __('app::auth.photo.label') }}">
    <div x-bind:hidden="editing" class="relative">
        <div class="relative grid size-24 place-items-center overflow-hidden rounded-full bg-linear-to-br from-primary-400 to-primary-600 text-3xl font-semibold text-white" aria-hidden="true">
            {{ $initials }}
            @if ($photoUrl)
                <img x-bind:hidden="removing" x-on:error="$el.hidden = true" src="{{ $photoUrl }}" alt=""
                    dusk="settings-photo-current" class="absolute inset-0 size-full object-cover">
            @endif
        </div>
        @if ($canChoosePhoto)
            <x-wirechat::button variant="plain" tabindex="-1" x-on:click="$refs.photoFile.click()" x-bind:disabled="busy || saving"
                class="absolute inset-0 rounded-full" aria-label="{{ __('app::auth.photo.choose') }}">
                <span class="wc-gradient absolute -end-1 -bottom-1 grid size-9 place-items-center rounded-full border-[3px] border-zinc-100 bg-primary-600 text-white hover:bg-primary-700 dark:border-zinc-950">
                    <x-wirechat::icons.camera class="size-[18px]" />
                </span>
            </x-wirechat::button>
        @endif
    </div>

    @if ($canChoosePhoto)
        <x-wirechat::input x-ref="photoFile" type="file" hidden accept="image/jpeg,image/png,image/webp" dusk="settings-photo-file"
            x-on:change="choose($event.target.files[0])" aria-label="{{ __('app::auth.photo.choose') }}" />
        <div x-cloak x-bind:hidden="!editing" class="app-photo-crop flex w-full flex-col items-center gap-2">
            <canvas tabindex="0" x-ref="crop" width="{{ $photoSize }}" height="{{ $photoSize }}" dusk="settings-photo-crop"
                role="img" aria-label="{{ __('app::auth.photo.label') }}" aria-describedby="wc-photo-hint-{{ $this->getId() }}"
                aria-keyshortcuts="ArrowLeft ArrowRight ArrowUp ArrowDown"
                class="size-[clamp(7rem,25cqh,10rem)] cursor-grab touch-none rounded-full select-none focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-500 active:cursor-grabbing"
                x-on:pointerdown="startPan($event)" x-on:pointermove="pan($event)" x-on:lostpointercapture="endPan()"
                x-on:keydown="nudge($event)"></canvas>
            <p class="text-[13px] leading-5 text-zinc-600 dark:text-zinc-400" id="wc-photo-hint-{{ $this->getId() }}">
                {{ __('app::auth.photo.hint') }}
            </p>
            <x-wirechat::label class="flex w-full max-w-72 items-center justify-center gap-3 px-2 text-sm font-medium">
                <span>{{ __('app::auth.photo.zoom') }}</span>
                <x-wirechat::input type="range" min="1" max="4" step="0.05" x-bind:value="zoom" x-on:input="magnify($el.valueAsNumber)"
                    x-bind:aria-valuetext="Math.round(zoom * 100) + '%'"
                    x-bind:disabled="saving" dusk="settings-photo-zoom" class="h-8 min-w-0 flex-1 cursor-pointer accent-primary-600" />
                <span class="w-11 text-end text-[13px] tabular-nums text-zinc-600 dark:text-zinc-400" aria-hidden="true" x-text="Math.round(zoom * 100) + '%'"></span>
            </x-wirechat::label>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-center gap-x-1 text-[15px] font-semibold">
        @if ($canChoosePhoto)
            <x-wirechat::button variant="plain" x-ref="choose" x-on:click="$refs.photoFile.click()" x-bind:disabled="busy || saving"
                dusk="settings-photo-choose" class="min-h-11 rounded-xl px-2 text-primary-700 hover:bg-zinc-200 dark:text-primary-300 dark:hover:bg-zinc-800">
                <x-wirechat::glyph name="photo" />
                {{ __('app::auth.photo.choose') }}
            </x-wirechat::button>
        @endif
        @if ($photoUrl)
            <x-wirechat::button variant="plain" x-ref="remove" x-bind:hidden="editing || removing || invalid" x-on:click="resetPhoto(true)" x-bind:disabled="busy || saving"
                dusk="settings-photo-remove" class="min-h-11 rounded-xl px-2 text-red-600 hover:bg-zinc-200 dark:text-red-400 dark:hover:bg-zinc-800">
                <x-wirechat::glyph name="trash" />
                {{ __('app::auth.photo.remove') }}
            </x-wirechat::button>
        @endif
        <x-wirechat::button variant="plain" x-ref="undo" x-cloak x-bind:hidden="!editing && !removing && !invalid" x-on:click="resetPhoto()" x-bind:disabled="busy || saving"
            dusk="settings-photo-undo" class="min-h-11 rounded-xl px-2 text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-zinc-800">
            <x-wirechat::glyph name="reset" />
            {{ __('app::auth.photo.undo') }}
        </x-wirechat::button>
    </div>
    <x-wirechat::field-error x-cloak x-bind:hidden="!invalid" dusk="settings-photo-invalid">
        {{ __('app::auth.photo.invalid') }}
    </x-wirechat::field-error>
</div>
