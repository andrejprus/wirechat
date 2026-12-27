{{-- Keeps the user "online" while the tab is visible and fills the status lines. --}}
@if ($presence)
    @include('wirechat::livewire.scripts')
    <span wire:key="wc-presence-owner-{{ $presence['channel'] === null ? 'local' : 'live' }}"
          x-data="wirechatPresence(@js($presence))" hidden data-wirechat-presence></span>
@endif
