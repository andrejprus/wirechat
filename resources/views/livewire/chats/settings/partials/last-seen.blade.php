{{-- Kept for published copies of the earlier security-privacy view, which include this file. --}}
<div x-data="wirechatPrivacy">
    <section class="space-y-3 text-left" dusk="settings-last-seen">
        <h3 class="px-3 text-sm font-semibold">{{ __('wirechat::presence.settings.heading') }}</h3>
        @include('wirechat::livewire.chats.settings.partials.last-seen-panel')
    </section>
</div>
