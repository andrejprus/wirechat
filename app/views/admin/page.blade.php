@extends('wirechat::layouts.app')

@section('content')
    <div class="h-full overflow-y-auto text-zinc-900 dark:text-zinc-100">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-semibold">{{ __('account::admin.title') }}</h1>
                <x-wirechat::link :href="url('/')" class="rounded-lg px-3 py-2 text-sm text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    {{ __('account::admin.nav.chats') }}
                </x-wirechat::link>
            </header>

            <nav class="flex flex-wrap gap-1 border-b border-zinc-200 pb-2 dark:border-zinc-700" aria-label="{{ __('account::admin.title') }}">
                @foreach ($links as $link)
                    <x-wirechat::link :href="$link['url']" :aria-current="$link['current'] ? 'page' : false" @class([
                        'rounded-lg px-3 py-2 text-sm font-medium outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500',
                        'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100' => $link['current'],
                        'text-zinc-500 hover:bg-zinc-50 dark:text-zinc-400 dark:hover:bg-zinc-800' => ! $link['current'],
                    ])>{{ $link['label'] }}</x-wirechat::link>
                @endforeach
            </nav>

            <div>
                @livewire($component)
            </div>
        </div>
    </div>
@endsection
