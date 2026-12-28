@if ($banner)
    <p role="status" dusk="site-banner" class="pointer-events-none fixed inset-x-2 top-2 z-50 mx-auto flex w-fit max-w-xl items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 shadow-sm dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
        <x-wirechat::glyph name="megaphone" />
        <span class="whitespace-pre-line wrap-anywhere" dir="auto">{{ $banner }}</span>
    </p>
@endif
