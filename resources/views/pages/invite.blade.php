@extends($pageLayout)

@section('content')

    <div class="min-h-full dark:text-white w-full flex items-center justify-center px-4 py-8">

        <div class=" max-w-xl  w-full text-center items-center  rounded-2xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex flex-col items-center justify-center gap-4">
                <x-wirechat::avatar group :src="$group->cover_url" class="size-20 shrink-0 " />

                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold break-words">{{ $group->name ?: __('wirechat::chat.group.invite_link.page.labels.group_fallback') }}</h1>

                    <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300 break-words">{{ __('wirechat::chat.group.invite_link.page.labels.invite_title') }}</p>
                </div>
            </div>


            <p class="text-sm">{{ __('wirechat::chat.group.invite_link.page.messages.invited_to_join_at', ['app' => config('app.name')]) }}</p>


            @isset($rulesUrl)
                <x-wirechat::link :href="$rulesUrl" dusk="invite_rules" icon="list" class="inline-flex items-center justify-center gap-1 text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('wirechat::group_rules.read_before') }}</x-wirechat::link>
            @endisset

            <div class="flex flex-col gap-3 justify-center">
                <form method="POST" action="{{ $joinUrl }}">
                    @csrf
                    <x-wirechat::button variant="plain" type="submit"
                        class="wc-gradient w-full w-full inline-flex justify-center items-center rounded-xl px-5 py-3 bg-[var(--primary-600)] text-white hover:bg-[var(--primary-700)] transition-all" icon="next" :icon-mirror="true">
                        {{ __('wirechat::chat.group.invite_link.page.actions.continue.label') }}
                    </x-wirechat::button>
                </form>
            </div>
        </div>
    </div>
@endsection
