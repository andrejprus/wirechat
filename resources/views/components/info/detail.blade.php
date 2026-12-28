{{-- One fact of a description list: the value with what it is under it, after a column kept for an icon. --}}
@props(['label' => null, 'icon' => null])
<div {{ $attributes->class('relative flex flex-col-reverse py-2 pe-4 ps-12') }} data-wc-detail>
    @if (filled($label))
        <dt class="wrap-anywhere text-[13px]/[18px] text-zinc-500 dark:text-zinc-400"><span dir="auto">{{ $label }}</span></dt>
    @endif
    <dd class="text-[15px]/[22px] text-zinc-900 dark:text-white">
        {{-- A row may name an icon of its own, or draw one: a 24 by 24 path and its colour. --}}
        @if ($icon !== null)
            <span class="absolute start-4 top-2 flex h-[22px] w-5 items-center justify-center" aria-hidden="true" data-wc-detail-icon>
                @if ($icon === 'map-pin')
                    <x-wirechat::icons.map-pin class="size-5" />
                @elseif (is_array($icon))
                    <x-wirechat::icons.sprite class="size-5 text-[color:oklch(var(--wc-tone)_var(--wc-chroma)_var(--wc-hue))] [--wc-tone:0.55] dark:[--wc-tone:0.77]"
                        style="--wc-hue: {{ $icon['hue'] }}; --wc-chroma: {{ $icon['chroma'] }}" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icon['path'] }}" />
                    </x-wirechat::icons.sprite>
                @endif
            </span>
        @endif
        {{ $slot }}
    </dd>
</div>
