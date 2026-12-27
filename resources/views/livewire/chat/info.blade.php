<div id="{{ $this->wirechatElementId('info-modal') }}" data-wc-presence-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}"
    class="flex min-h-full flex-col gap-3 bg-[var(--wc-light-secondary)] pb-4 dark:bg-[var(--wc-dark-primary)]">

    <x-wirechat::info.header :title="__('wirechat::chat.info.heading.label')" :title-id="'wc-title-'.$this->getId()" />

    <header class="-mt-3 flex min-w-0 flex-col items-center px-4 pb-1 text-center">
        {{-- Same target as the named link below. --}}
        <a @if (filled($receiver?->wirechat_profile_url)) href="{{ $receiver->wirechat_profile_url }}" @endif tabindex="-1" aria-hidden="true" class="size-28 shrink-0">
            <x-wirechat::avatar :src="$wirechat_avatar_url" class="size-28" />
        </a>
        <a class="mt-3 max-w-full rounded-lg outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500" @dusk="receiver_name"
            @if (filled($receiver?->wirechat_profile_url)) href="{{ $receiver->wirechat_profile_url }}" @endif>
            <h5 class="wrap-anywhere text-xl font-semibold dark:text-white">{{ $receiver?->wirechat_name }}</h5>
        </a>
        <div class="w-full [&_span.wc-status]:mx-auto">
            @include('wirechat::livewire.chat.partials.status', ['centered' => true])
        </div>
    </header>

    <x-wirechat::info.actions :conversation="$conversation->getKey()" :write="$canWrite" :search="$canSearch" :danger="$dangerActions" />

    @include('wirechat::livewire.chat.partials.profile-card')

    @include('wirechat::livewire.chat.partials.shared-media')

    <x-wirechat::info.danger :items="$dangerActions" />
</div>
