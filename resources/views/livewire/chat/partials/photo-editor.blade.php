{{-- Text, emoji and "@" tags on a photo that is not sent yet. --}}
{{-- No box of its own: while closed it must not take room above the input. --}}
<div class="contents" x-data="wirechatPhotoEditor(@js($editor))" wire:ignore wire:key="wc-photo-editor-{{ $conversation->getKey() }}" data-wc-photo-editor data-remove-tag="{{ __('wirechat::media.editor.remove_tag') }}">
    <x-wirechat::native-dialog x-ref="dialog" aria-labelledby="{{ $this->wirechatElementId('photo-editor-title') }}" dusk="photo-editor"
        stop-escape x-on:paste="$event.stopPropagation()" x-on:drop.prevent="$event.stopPropagation()"
        class="wc-dialog-still max-h-[calc(100dvh-1rem)] w-[min(40rem,calc(100vw-1rem))] max-w-none overflow-y-auto p-0 text-start dark:bg-zinc-800 dark:text-zinc-100">
        <div class="flex flex-col gap-3 p-4">
            {{-- Focus starts here: on a phone a focused field would open the keyboard over the photo. --}}
            <h2 id="{{ $this->wirechatElementId('photo-editor-title') }}" tabindex="-1" autofocus class="text-base font-semibold outline-hidden">{{ __('wirechat::media.editor.title') }}</h2>

            <div class="flex justify-center">
                <div x-ref="stage" class="relative inline-block max-w-full select-none overflow-hidden" dir="ltr">
                    <img x-ref="photo" x-bind:src="src" x-on:load="measure()" alt="" draggable="false" class="block max-h-[45dvh] max-w-full">
                    <template x-for="layer in layers" :key="layer.id">
                        <x-wirechat::button variant="plain" x-text="layer.text" x-bind:style="layerStyle(layer)" x-bind:aria-pressed="(layer.id === selectedId).toString()"
                            x-bind:class="layer.id === selectedId && 'outline-2 outline-dashed outline-primary-500'"
                            x-on:pointerdown="grab($event, layer.id)" x-on:pointermove="drag($event)" x-on:pointerup="drop()" x-on:pointercancel="drop()" x-on:lostpointercapture="drop()"
                            x-on:focus="select(layer.id)" x-on:keydown="nudge($event, layer.id)"
                            class="absolute -translate-x-1/2 -translate-y-1/2 cursor-move touch-none! whitespace-pre rounded-sm leading-tight"></x-wirechat::button>
                    </template>
                </div>
            </div>

            {{-- Keep editing controls and their listeners out of unopened chats. --}}
            <template x-if="drawable">
                <div class="flex flex-col gap-2">
                    <div class="flex gap-2">
                        <x-wirechat::input type="text" x-model="draft" x-on:keydown.enter.prevent="addText()" maxlength="100" dir="auto" dusk="photo-text"
                            aria-label="{{ __('wirechat::media.editor.text') }}" placeholder="{{ __('wirechat::media.editor.text') }}"
                            class="min-w-0 flex-1 rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100" />
                        <x-wirechat::button icon="plus" variant="secondary" x-on:click="addText()" x-bind:disabled="!draft.trim()" dusk="photo-add-text">{{ __('wirechat::media.editor.add_text') }}</x-wirechat::button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('wirechat::media.editor.emoji') }}">
                        <x-wirechat::button variant="secondary" x-on:click="showEmojis()" aria-haspopup="dialog" dusk="photo-emoji-button"
                            class="min-h-11 grow gap-2">
                            <x-wirechat::icons.emoji-face class="size-5 shrink-0" />
                            {{ __('wirechat::media.editor.all_emoji') }}
                        </x-wirechat::button>
                        <div x-show="stickers.length" class="flex grow flex-wrap justify-evenly">
                            <template x-for="sticker in stickers" :key="sticker">
                                <x-wirechat::button variant="plain" x-text="sticker" x-on:click="add(sticker)"
                                    class="grid size-11 cursor-pointer place-items-center rounded-lg text-2xl outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-700"></x-wirechat::button>
                            </template>
                        </div>
                    </div>

                    <template x-if="selectedId !== null">
                        <div class="flex flex-col gap-2 rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                            <x-wirechat::input type="text" x-bind:value="selected()?.text ?? ''" x-on:input="change('text', $event.target.value)" maxlength="100" dir="auto"
                                aria-label="{{ __('wirechat::media.editor.text') }}" dusk="photo-selected-text"
                                class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100" />
                            <x-wirechat::label class="flex items-center gap-2 text-sm">
                                <span>{{ __('wirechat::media.editor.size') }}</span>
                                <x-wirechat::input type="range" min="0.03" max="0.4" step="0.005" x-bind:value="selected()?.size ?? 0.1" x-on:input="change('size', Number($event.target.value))"
                                    dusk="photo-size" class="min-w-0 flex-1" />
                            </x-wirechat::label>
                            <div class="flex flex-wrap items-center gap-2">
                                <template x-for="colour in colours" :key="colour">
                                    <x-wirechat::button variant="plain" x-bind:style="{ backgroundColor: colour }" x-on:click="change('color', colour)"
                                        x-bind:aria-label="colour" x-bind:aria-pressed="(selected()?.color === colour).toString()"
                                        x-bind:class="selected()?.color === colour && 'ring-2 ring-primary-500 ring-offset-2'"
                                        class="size-8 cursor-pointer rounded-full border border-zinc-300 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-600"></x-wirechat::button>
                                </template>
                                <x-wirechat::input type="color" x-bind:value="selected()?.color ?? '#ffffff'" x-on:input="change('color', $event.target.value)"
                                    aria-label="{{ __('wirechat::media.editor.colour') }}" class="h-8 w-10 cursor-pointer rounded border border-zinc-300 bg-transparent dark:border-zinc-600" />
                                <x-wirechat::button variant="danger" size="sm" icon="trash" x-on:click="remove(selectedId)" class="ms-auto" dusk="photo-delete-layer">{{ __('wirechat::media.editor.delete') }}</x-wirechat::button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="src && canTag">
                <div class="flex flex-col gap-2">
                    <ul x-show="tags.length" class="flex flex-wrap gap-1">
                        <template x-for="person in tags" :key="person.id">
                            <li class="flex items-center gap-1 rounded-full bg-zinc-100 ps-3 text-sm dark:bg-zinc-700">
                                <span dir="auto" x-text="'@' + person.name"></span>
                                <x-wirechat::button variant="plain" x-on:click="untag(person.id)" x-bind:aria-label="$root.dataset.removeTag + ': ' + person.name"
                                    class="grid size-8 cursor-pointer place-items-center rounded-full outline-hidden hover:bg-zinc-200 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-600">
                                    <x-wirechat::glyph name="x" bare class="size-4" stroke="2" />
                                </x-wirechat::button>
                            </li>
                        </template>
                    </ul>
                    <x-wirechat::input type="text" x-model="search" x-on:input="lookUp()" x-on:focus="lookUp()" x-on:keydown.enter.prevent="tagFirst()" maxlength="50" autocomplete="off" dir="auto" dusk="photo-tag-search"
                        aria-label="{{ __('wirechat::media.editor.tag') }}" placeholder="{{ __('wirechat::media.editor.tag') }}"
                        class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-base text-zinc-900 focus:border-primary-500 focus:ring-primary-500 dark:border-zinc-600 dark:bg-zinc-900 dark:text-zinc-100" />
                    <ul x-show="matches.length" class="max-h-40 overflow-y-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <template x-for="member in matches" :key="member.id">
                            <li>
                                <x-wirechat::button variant="plain" x-on:click="tag(member)" dusk="photo-tag-option"
                                    class="flex min-h-11 w-full cursor-pointer items-center gap-2 px-3 text-start text-sm outline-hidden hover:bg-zinc-100 focus-visible:bg-zinc-100 dark:hover:bg-zinc-700 dark:focus-visible:bg-zinc-700">
                                    <span class="truncate" dir="auto" x-text="member.name"></span>
                                    <span x-show="member.username" class="truncate text-xs text-zinc-500 dark:text-zinc-400" dir="ltr" x-text="'@' + member.username"></span>
                                </x-wirechat::button>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>

            <div class="flex justify-end gap-2">
                <x-wirechat::button variant="secondary" icon="x" x-on:click="close()" dusk="photo-cancel">{{ __('wirechat::media.editor.cancel') }}</x-wirechat::button>
                <x-wirechat::button icon="check" variant="primary" x-on:click="save()" x-bind:disabled="saving" x-bind:aria-busy="saving" dusk="photo-done">{{ __('wirechat::media.editor.done') }}</x-wirechat::button>
            </div>
        </div>
    </x-wirechat::native-dialog>

    {{-- Keep the canvas and its controls in place behind the catalogue. --}}
    <x-wirechat::native-dialog x-ref="emojiDialog" aria-label="{{ __('wirechat::media.editor.all_emoji') }}" dusk="photo-emoji-dialog"
        stop-escape x-on:paste="$event.stopPropagation()"
        class="max-h-[calc(100dvh-1rem)] w-[min(32rem,calc(100vw-1rem))] max-w-none overflow-hidden p-0 text-start dark:bg-zinc-800 dark:text-zinc-100">
        <div class="flex h-[min(34rem,calc(100dvh-1.25rem))] flex-col">
            <x-wirechat::dialog-bar :close-label="__('wirechat::media.close')">
                <h2 tabindex="-1" autofocus class="text-base font-semibold outline-hidden">{{ __('wirechat::media.editor.all_emoji') }}</h2>
            </x-wirechat::dialog-bar>
            <div class="wc-emoji-panel relative flex min-h-0 w-full flex-1 py-2 sm:px-3">
                @include('wirechat::livewire.chat.partials.emoji-catalog', ['pickerDusk' => 'photo-emoji-picker'])
            </div>
        </div>
    </x-wirechat::native-dialog>
</div>
