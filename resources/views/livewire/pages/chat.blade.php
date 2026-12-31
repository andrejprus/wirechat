<div class="w-full flex min-h-full h-full rounded-lg"
    x-data="wirechatDropGuard" x-on:dragover="refuse($event)" x-on:drop="refuse($event)">
    <h1 class="sr-only">{{ __('wirechat::chats.labels.heading') }}</h1>
    @if ($vueChat)
        @include('wirechat::livewire.chat.vue-frame')
    @else
    <div data-wc-chat-list-pane class=" hidden md:grid bg-inherit border-r border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)]   dark:bg-inherit  relative w-full h-full md:w-[360px] lg:w-[400px] xl:w-[500px]  shrink-0 overflow-y-auto  ">
       @if ($vueList)
           @include('wirechat::livewire.chats.vue-list')
       @else
           <livewire:wirechat.chats :panel="$panel" />
       @endif
    </div>

    <div data-wc-main class="  grid  w-full  grow  h-full min-h-min relative overflow-y-auto"  style="contain:content">
      @if ($chatLocked)
        <livewire:wirechat.chat.lock :panel="$panel" :conversation="$this->conversation->id" />
      @else
        <livewire:wirechat.chat :panel="$panel"  conversation="{{$this->conversation->id}}"/>
      @endif
    </div>

    @endif
</div>
