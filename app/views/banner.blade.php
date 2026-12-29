@if ($banner)
    <p role="status" dusk="site-banner" class="wc-fade-in pointer-events-none fixed inset-x-2 top-2 z-50 mx-auto flex w-fit max-w-xl items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900 shadow-sm dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
        <x-wirechat::glyph name="megaphone" class="mt-0.5" />
        <span class="whitespace-pre-line wrap-anywhere" dir="auto">{{ $banner }}</span>
    </p>
@endif
@if ($announcements)
    <div class="pointer-events-none fixed inset-x-2 bottom-2 z-50 mx-auto flex max-h-[60vh] max-w-xl flex-col gap-2 overflow-y-auto">
        @foreach ($announcements as $announcement)
            <section role="{{ $announcement['urgent'] ? 'alert' : 'status' }}" dusk="announcement-{{ $announcement['id'] }}" @class([
                'wc-fade-in pointer-events-auto rounded-xl border p-3 text-sm shadow-lg wrap-anywhere',
                'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-100' => $announcement['urgent'],
                'border-zinc-200 bg-white text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100' => ! $announcement['urgent'],
            ])>
                <h2 class="flex items-center gap-2 font-semibold" dir="auto"><x-wirechat::glyph name="megaphone" />{{ $announcement['title'] }}</h2>
                <p class="mt-1 whitespace-pre-line" dir="auto">{{ $announcement['body'] }}</p>
                <form method="POST" action="{{ route('announcements.read', $announcement['id']) }}" class="mt-2 flex justify-end">
                    @csrf
                    <x-wirechat::button variant="plain" type="submit" icon="check" class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 font-medium underline">
                        {{ __($announcement['confirm'] ? 'account::announcements.confirm' : 'account::announcements.close') }}
                    </x-wirechat::button>
                </form>
            </section>
        @endforeach
    </div>
@endif
