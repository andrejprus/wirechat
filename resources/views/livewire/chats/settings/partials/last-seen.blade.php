{{-- Kept for published copies of the earlier security-privacy view, which include this file. --}}
<div x-data="wirechatPrivacy">
    <section class="space-y-3 text-left" data-wc-screen="last-seen" dusk="settings-last-seen">
        <h3 id="{{ $this->wirechatElementId('settings-last-seen').'-title' }}" class="px-3 text-sm font-semibold">{{ __('wirechat::presence.settings.heading') }}</h3>
        @include('wirechat::livewire.chats.settings.partials.last-seen-panel')
    </section>
</div>
