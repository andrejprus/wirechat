{{-- A link that was revoked, ran out or was used up. --}}
@extends(\Wirechat\Wirechat\Facades\Wirechat::currentPanel()->getInvitePageLayout())

@section('content')
    <div class="flex min-h-full w-full items-center justify-center px-4 py-8 dark:text-white">
        <div class="w-full max-w-md space-y-4 rounded-2xl border border-zinc-200 bg-white p-6 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-800 sm:p-8">
            <x-wirechat::icons.link class="mx-auto size-10 text-zinc-500 dark:text-zinc-400" />
            <h1 class="break-words text-xl font-semibold">{{ __('wirechat::errors.invite_link_inactive') }}</h1>
            <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ __('wirechat::errors.invite_inactive_hint') }}</p>
            @if ($home !== null)
                <a href="{{ $home }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--primary-600)] px-5 py-3 text-white transition-colors outline-hidden hover:bg-[var(--primary-700)] focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">{{ __('wirechat::errors.invite_inactive_home') }}</a>
            @endif
        </div>
    </div>
@endsection
