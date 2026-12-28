@extends($pageLayout)

@section('content')
    <h1 class="sr-only">{{ __('wirechat::chats.labels.heading') }}</h1>
    <div class="w-full h-full min-h-full flex rounded-lg"
        x-data="wirechatDropGuard" x-on:dragover="refuse($event)" x-on:drop="refuse($event)">

        <div class="relative  w-full h-full  border-r  border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)]  md:w-[360px] lg:w-[400px] xl:w-[500px] shrink-0 overflow-y-auto  ">
            <livewire:wirechat.chats :panel="$panel" />
        </div>


        <div data-wc-main data-wc-wallpaper class="wc-gradient-pane hidden md:grid h-full min-h-full w-full bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]  h-full relative overflow-y-auto"  style="contain:content">
            {{-- Nothing by default. A host can add this view, for example the signed-in account. --}}
            @includeIf('wirechat::livewire.partials.account', ['panel' => $panel, 'spot' => 'pane', 'class' => 'wc-account-corner'])
            <div class="m-auto text-center justify-center flex gap-3 flex-col   items-center  col-span-12">

                <span class="grid size-16 place-items-center rounded-full wc-gradient-avatar ">
                    <x-wirechat::icons.message-plus-circle class="size-7" />
                </span>
                <p class="wc-welcome max-w-xs px-4 text-[15px] font-medium text-zinc-600 dark:text-zinc-300">@lang('wirechat::pages.chat.messages.welcome')</p>

            </div>
        </div>
    </div>

@endsection
