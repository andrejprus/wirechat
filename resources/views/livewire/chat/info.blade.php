<div id="{{ $this->wirechatElementId('info-modal') }}" data-wc-presence-scope="{{ $this->panel()->getId() }}:{{ $this->wirechatViewer }}"
    class="flex min-h-full flex-col gap-3 bg-[var(--wc-light-secondary)] pb-4 dark:bg-[var(--wc-dark-primary)]">

    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
    <x-wirechat::info.header :title="__('wirechat::chat.info.heading.label')" :title-id="'wc-title-'.$this->getId()" />

    <header class="-mt-3 flex min-w-0 flex-col items-center px-4 pb-1 text-center">
        {{-- Same target as the named link below. --}}
        <x-wirechat::info.profile-link :url="$receiver?->wirechat_profile_url" tabindex="-1" aria-hidden="true" class="size-28 shrink-0">
            <x-wirechat::avatar :src="$wirechat_avatar_url" class="size-28" />
        </x-wirechat::info.profile-link>
        <x-wirechat::info.profile-link :url="$receiver?->wirechat_profile_url" class="mt-3 max-w-full rounded-lg" dusk="receiver_name">
            <h5 class="wrap-anywhere text-xl font-semibold dark:text-white">{{ $receiver?->wirechat_name }}</h5>
        </x-wirechat::info.profile-link>
        <div class="w-full [&_span.wc-status]:mx-auto">
            @include('wirechat::livewire.chat.partials.status', ['centered' => true])
        </div>
        <x-wirechat::user-status :status="$peerStatus ?? null" class="mt-1 text-sm" />
    </header>

    <x-wirechat::info.actions :conversation="$conversation->getKey()" :write="$canWrite" :search="$canSearch" :danger="$dangerActions" />

    @include('wirechat::livewire.chat.partials.profile-card')

    @include('wirechat::livewire.chat.partials.lock-row')

    @if (($contactLists ?? null) !== null)
        @include('wirechat::livewire.chat.partials.contact-lists')
    @endif

    @include('wirechat::livewire.chat.partials.important-row')

    @include('wirechat::livewire.chat.partials.shared-media')

    <x-wirechat::info.danger :items="$dangerActions" />
    @include('wirechat::livewire.chat.partials.info-extra')
</div>
