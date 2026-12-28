{{-- Where the link in the dialog really leads. "link" is the Alpine value of the confirm dialog. --}}
<div x-show="link" class="mt-3 space-y-3 text-start text-sm" dusk="link-details">
    {{-- The host the browser connects to is the large one: letters that pass for others stay small above it. --}}
    <div class="text-center">
        <p x-show="link?.unicode" class="text-xs text-zinc-500 dark:text-zinc-400">
            <bdi dir="ltr" x-text="link?.unicode" dusk="link-unicode" class="block text-sm wrap-anywhere"></bdi>
            {{ __('wirechat::links.punycode') }}
        </p>
        <p dir="ltr" x-text="link?.host" dusk="link-host" class="text-xl font-bold wrap-anywhere"></p>
    </div>

    <ul class="space-y-1.5">
        @foreach (['mixed', 'idn', 'userinfo', 'ip', 'insecure'] as $warning)
            <li x-show="link?.[$el.dataset.flag]" data-flag="{{ $warning }}" dusk="link-warning-{{ $warning }}"
                class="flex gap-2 rounded-lg bg-amber-100 px-3 py-2 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">
                <x-wirechat::glyph name="warning" class="mt-0.5 size-4 shrink-0" />
                <span>{{ __('wirechat::links.'.$warning) }}</span>
            </li>
        @endforeach
    </ul>

    <p class="text-xs text-zinc-500 dark:text-zinc-400">
        {{ __('wirechat::links.address') }}
        <bdi dir="ltr" x-text="link?.url" dusk="link-url" class="mt-1 block max-h-28 overflow-y-auto rounded-lg bg-zinc-100 px-3 py-2 font-mono break-all text-zinc-900 select-all dark:bg-zinc-700 dark:text-zinc-100"></bdi>
    </p>
</div>
