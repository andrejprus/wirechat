<x-wirechat::icons.sprite class="size-5 shrink-0 text-[color:oklch(var(--wc-tone)_var(--wc-chroma)_var(--wc-hue))] [--wc-tone:0.55] dark:[--wc-tone:0.77]"
    style="--wc-hue: {{ $icon['hue'] }}; --wc-chroma: {{ $icon['chroma'] }}" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $icon['path'] }}" />
</x-wirechat::icons.sprite>
