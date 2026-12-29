<div x-data="occasionReminders(@js($announces))" x-on:wc-occasions-changed.window="$wire.$refresh()" wire:poll.900s.keep-alive>
    @if ($items)
        <section aria-label="{{ __('account::occasions.heading') }}" dusk="occasion-card"
            class="wc-fade-in mx-2 my-1.5 max-h-48 overflow-y-auto overscroll-contain rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-900 shadow-sm divide-y divide-zinc-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:divide-zinc-700">
            @foreach ($items as $item)
                <div class="flex items-center gap-2 p-2" wire:key="occasion-{{ $item['kind'] }}-{{ $item['peer'] }}">
                    <x-wirechat::avatar :src="$item['avatar']" class="size-9" />
                    <div class="min-w-0 flex-1">
                        <p class="flex items-start gap-1.5 text-sm wrap-anywhere" dir="auto">
                            <x-wirechat::glyph :name="$item['glyph']" class="mt-0.5 text-wc-brand" />
                            <span class="min-w-0">{{ $item['text'] }}</span>
                        </p>
                        @if ($item['today'])
                            <x-wirechat::button variant="secondary" size="sm" class="mt-1" icon="chat" dusk="occasion-open-{{ $item['kind'] }}-{{ $item['peer'] }}"
                                data-url="{{ $item['url'] }}" data-conversation="{{ $item['conversation'] }}" data-panel="{{ $this->panel()->getId() }}"
                                x-on:click="open">
                                {{ __('account::occasions.'.$item['action']) }}
                            </x-wirechat::button>
                        @endif
                    </div>
                    <x-wirechat::header-button wire:click="dismiss('{{ $item['kind'] }}', {{ $item['peer'] }})" wire:loading.attr="disabled" wire:target="dismiss"
                        aria-label="{{ __('account::occasions.dismiss') }}" title="{{ __('account::occasions.dismiss') }}" dusk="occasion-dismiss-{{ $item['kind'] }}-{{ $item['peer'] }}">
                        <x-wirechat::glyph name="x" bare class="size-4" />
                    </x-wirechat::header-button>
                </div>
            @endforeach
        </section>
    @endif
</div>
