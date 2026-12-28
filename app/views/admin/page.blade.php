@extends('wirechat::layouts.app')

@push('wirechat-banner')
    @include('app::banner')
@endpush

@section('content')
    <div class="h-full overflow-y-auto text-zinc-900 dark:text-zinc-100">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="flex items-center gap-2 text-xl font-semibold"><x-wirechat::glyph name="shield" bare class="size-6" />{{ __('account::admin.title') }}</h1>
                <x-wirechat::link :href="url('/')" icon="chat" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    {{ __('account::admin.nav.chats') }}
                </x-wirechat::link>
            </header>

            <nav class="flex flex-wrap gap-1 border-b border-zinc-200 pb-2 dark:border-zinc-700" aria-label="{{ __('account::admin.title') }}">
                @foreach ($links as $link)
                    <x-wirechat::link :href="$link['url']" :aria-current="$link['current'] ? 'page' : false" @class([
                        'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                        'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => $link['current'],
                        'text-zinc-500 hover:bg-zinc-50 dark:text-zinc-400 dark:hover:bg-zinc-800' => ! $link['current'],
                    ])><x-wirechat::glyph :name="$link['icon']" />{{ $link['label'] }}</x-wirechat::link>
                @endforeach
            </nav>

            <h2 class="flex items-center gap-2 text-lg font-semibold"><x-wirechat::glyph :name="$headingIcon" bare class="size-5" />{{ $heading }}</h2>

            <x-wirechat::failure-notice page />

            <div>
                @livewire($component, $arguments)
                @livewire('app.admin.peek')
            </div>
        </div>
    </div>
@endsection
