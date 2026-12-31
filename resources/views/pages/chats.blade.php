@extends($pageLayout)

@section('content')
    <h1 class="sr-only">{{ __('wirechat::chats.labels.heading') }}</h1>
    <div class="w-full h-full min-h-full flex rounded-lg"
        x-data="wirechatDropGuard" x-on:dragover="refuse($event)" x-on:drop="refuse($event)">
        @if ($vueChat)
            @include('wirechat::livewire.chat.vue-frame')
        @else

        <div class="relative  w-full h-full  border-r  border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)]  md:w-[360px] lg:w-[400px] xl:w-[500px] shrink-0 overflow-y-auto  ">
            @if ($vueList)
                @include('wirechat::livewire.chats.vue-list')
            @else
                <livewire:wirechat.chats :panel="$panel" />
            @endif
        </div>


        @include('wirechat::livewire.pages.partials.welcome-pane', ['isMain' => true])
        @endif
    </div>

@endsection
