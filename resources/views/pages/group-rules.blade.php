@extends($pageLayout)

@section('content')
    <div class="flex min-h-full w-full items-start justify-center px-4 py-8 text-zinc-900 dark:text-white">
        <article class="w-full max-w-2xl space-y-4 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-800">
            <header class="space-y-1">
                <h1 class="text-2xl font-semibold wrap-anywhere">{{ __('wirechat::group_rules.title') }}</h1>
                <p class="text-sm wrap-anywhere text-zinc-500 dark:text-zinc-400">{{ $groupName }}</p>
            </header>

            @if ($segments === [])
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::group_rules.empty') }}</p>
            @else
                <x-wirechat::group-rules :segments="$segments" />
            @endif

            @if ($back)
                <x-wirechat::link :href="$back" icon="previous" :icon-mirror="true" class="inline-flex items-center gap-1 text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('wirechat::group_rules.back') }}</x-wirechat::link>
            @endif
        </article>
    </div>
@endsection
