@extends('app::layouts.chat', ['zoomable' => true])

@section('content')
    <div class="wc-console flex h-full min-w-0 flex-col bg-zinc-50 text-zinc-900 lg:flex-row dark:bg-zinc-950 dark:text-zinc-100">
        <div class="flex items-center gap-2 border-b border-zinc-200 bg-white px-3 py-2 lg:hidden dark:border-zinc-800 dark:bg-zinc-900">
            <x-wirechat::button variant="icon" icon="list" popovertarget="admin-menu" aria-label="{{ __('account::admin.menu') }}"></x-wirechat::button>
            <p class="flex min-w-0 flex-1 items-center gap-2 text-sm font-semibold"><x-wirechat::glyph name="shield" flush class="shrink-0" /><span class="truncate">{{ __('account::admin.title') }}</span></p>
            <x-wirechat::link :href="url('/')" aria-label="{{ __('account::admin.nav.chats') }}" title="{{ __('account::admin.nav.chats') }}"
                class="grid size-11 shrink-0 place-items-center rounded-full outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-zinc-800">
                <x-wirechat::glyph name="chat" bare class="size-5" />
            </x-wirechat::link>
        </div>

        <nav id="admin-menu" popover aria-label="{{ __('account::admin.title') }}"
            class="wc-side-menu fixed inset-y-0 start-0 end-auto m-0 h-full max-h-none w-72 max-w-[85vw] flex-col gap-4 overflow-y-auto overscroll-contain border-0 border-e border-zinc-200 bg-white p-3 text-zinc-900 backdrop:bg-black/50 open:flex lg:static lg:flex lg:w-60 lg:shrink-0 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-100">
            <div class="flex items-center gap-2 px-2">
                <x-wirechat::glyph name="shield" bare class="size-5 shrink-0 text-primary-600 dark:text-primary-400" />
                <p class="min-w-0 flex-1 text-sm font-semibold wrap-anywhere">{{ __('account::admin.title') }}</p>
                <x-wirechat::button variant="icon" icon="x" popovertarget="admin-menu" popovertargetaction="hide" class="lg:hidden" aria-label="{{ __('wirechat::chat.accessibility.close') }}"></x-wirechat::button>
            </div>

            @foreach ($sections as $section)
                <div class="flex flex-col gap-0.5">
                    <p class="px-2 pb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $section['label'] }}</p>
                    @foreach ($section['links'] as $link)
                        <x-wirechat::link :href="$link['url']" :aria-current="$link['current'] ? 'page' : false" @class([
                            'flex min-h-9 items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                            'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-200' => $link['current'],
                            'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => ! $link['current'],
                        ])><x-wirechat::glyph :name="$link['icon']" /><span class="min-w-0 wrap-anywhere">{{ $link['label'] }}</span></x-wirechat::link>
                    @endforeach
                </div>
            @endforeach

            <x-wirechat::link :href="url('/')" class="mt-auto flex min-h-9 items-center gap-2.5 rounded-lg border-t border-zinc-200 px-2 py-2 text-sm text-zinc-600 outline-hidden hover:bg-zinc-100 focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <x-wirechat::glyph name="previous" />{{ __('account::admin.nav.chats') }}
            </x-wirechat::link>
        </nav>

        <div class="@container min-h-0 min-w-0 flex-1 overflow-y-auto">
            <div data-wc-content class="relative flex w-full flex-col gap-4 py-4">
                <h1 class="flex min-w-0 items-center gap-2.5 px-4 text-2xl font-semibold tracking-tight" title="{{ $heading }}"><x-wirechat::glyph :name="$headingGlyph ?? 'info'" flush class="size-6 shrink-0" /><span class="truncate">{{ $heading }}</span></h1>

                <x-wirechat::failure-notice page />

                <div class="min-w-0">
                    @livewire($component, $arguments)
                    @livewire('app.admin.peek')
                </div>

                @include('app::deployed-version', ['spacing' => 'px-4'])
            </div>
        </div>
    </div>
@endsection
