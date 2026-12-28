@extends('app::auth.layout', ['title' => __('account::android.title', ['version' => $version])])

@section('form')
    <p class="mt-3">{{ __('account::android.text') }}</p>

    {{-- The first app saves only a same-origin link that has a download attribute. --}}
    <x-wirechat::link href="/android/Wirechat.apk" download="Wirechat.apk" icon="download"
        class="mt-6 inline-flex w-full items-center justify-center gap-1 rounded-lg px-4 py-3 text-sm font-medium wc-gradient bg-[var(--primary-600)] text-white hover:bg-[var(--primary-700)]">{{ __('account::android.download') }}</x-wirechat::link>

    <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::android.install') }}</p>
    <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ __('account::android.browser') }}</p>
    <p class="mt-1 text-sm font-medium wrap-anywhere" dir="ltr">{{ $address }}</p>
@endsection
