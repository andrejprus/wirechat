{{-- The one question of a page: what wire:confirm and the scripts ask before they act. Printed by @wirechatAssets. --}}
@props(['links' => false])
<div x-data="wirechatConfirm" x-on:wirechat-confirm.window="ask($event)" x-on:livewire:navigating.document="close()" x-on:click.stop @if ($links) data-wc-link-warning @endif data-wc-reload="{{ __('wirechat::errors.actions.reload') }}"
    data-wc-expired="{{ __('wirechat::errors.pages.419.text') }}" data-wc-unexpected="{{ __('wirechat::errors.unexpected') }}">
    @once
        @include('wirechat::livewire.scripts')
    @endonce
    <x-wirechat::native-dialog x-ref="dialog" role="alertdialog" aria-labelledby="wc-confirm-message" dusk="confirm-dialog" stop-escape data-wc-question
        class="w-[min(22rem,calc(100vw-2rem))] p-0 text-center dark:bg-zinc-800 dark:text-zinc-100">
        <div class="p-5">
            <span aria-hidden="true" class="mx-auto grid size-12 place-items-center rounded-full [&_svg]:!m-0 [&_svg]:!size-6"
                x-bind:class="danger ? 'bg-red-500/10 text-red-600 dark:text-red-400' : 'bg-primary-500/10 text-primary-600 dark:text-primary-400'">
                <span x-ref="icon" class="contents"></span>
                <span x-show="plain && ! link" class="contents"><x-wirechat::glyph name="warning" /></span>
                @if ($links)
                    <span x-show="link" class="contents"><x-wirechat::glyph name="open" :mirror="true" /></span>
                @endif
            </span>
            <p id="wc-confirm-message" x-text="link ? $el.dataset.link : message" data-link="{{ __('wirechat::links.title') }}" class="mt-3 text-base font-medium whitespace-pre-line wrap-anywhere"></p>

            <x-wirechat::input type="text" readonly dir="ltr" x-show="value" x-bind:value="value" x-on:focus="$el.select()" autofocus
                aria-labelledby="wc-confirm-message" class="mt-3 w-full rounded-lg border border-zinc-300 bg-transparent px-3 py-2 text-start text-sm dark:border-zinc-600" />

            @if ($links)
                <x-wirechat::link-details />
            @endif

            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <x-wirechat::button variant="plain" autofocus x-on:click="close()" icon="x" dusk="confirm-cancel"
                    class="min-h-11 flex-1 whitespace-nowrap cursor-pointer justify-center rounded-lg bg-zinc-100 px-4 text-sm font-medium text-zinc-800 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-600">
                    <span x-show="! value">{{ __('wirechat::chat.actions.delete_message.cancel') }}</span>
                    <span x-show="value">{{ __('wirechat::chat.accessibility.close') }}</span>
                </x-wirechat::button>
                <x-wirechat::button variant="plain" x-show="! value && ! link" x-on:click="confirm($event)" dusk="confirm-accept"
                    class="min-h-11 flex-1 cursor-pointer justify-center rounded-lg px-4 text-sm font-semibold text-white"
                    x-bind:class="danger ? 'bg-red-600 hover:bg-red-700' : 'wc-gradient bg-primary-600 hover:bg-primary-700'">
                    <span x-text="label"></span>
                </x-wirechat::button>
                @if ($links)
                    <x-wirechat::button variant="plain" x-show="link" x-on:click="copyLink($event)" icon="copy" dusk="link-copy"
                        data-copied="{{ __('wirechat::links.copied') }}" data-prompt="{{ __('wirechat::links.copy_prompt') }}"
                        class="min-h-11 flex-1 whitespace-nowrap cursor-pointer justify-center rounded-lg bg-zinc-100 px-4 text-sm font-medium text-zinc-800 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-600">
                        {{ __('wirechat::links.copy') }}
                    </x-wirechat::button>
                    <x-wirechat::link x-show="link" x-bind:href="link?.url" x-on:click="openLink($event)" target="_blank" rel="noopener noreferrer nofollow" dusk="link-open"
                        class="inline-flex min-h-11 flex-1 whitespace-nowrap items-center justify-center rounded-lg px-4 text-sm font-semibold text-white outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500"
                        x-bind:class="link?.insecure || link?.userinfo || link?.ip || link?.idn ? 'bg-red-600 hover:bg-red-700' : 'wc-gradient bg-primary-600 hover:bg-primary-700'">
                        {{ __('wirechat::links.open') }}
                    </x-wirechat::link>
                @endif
            </div>
        </div>
    </x-wirechat::native-dialog>
</div>
