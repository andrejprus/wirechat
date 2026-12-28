@include('wirechat-package::livewire.chat.partials.message-actions')

@if (! $belongsToAuth)
    <span x-data="wirechatActions" class="contents">
        <x-wirechat::dropdown-item dusk="report_message_button"
            x-on:click="openWirechatModal($event, 'app.report', { kind: 'message', conversation: {{ (int) $conversation->id }}, token: messageToken($event), widget: {{ $this->isWidget() ? 'true' : 'false' }}, panel: {{ json_encode($this->panel) }} })">
            <x-wirechat::glyph name="flag" />
            {{ __('account::reports.report') }}
        </x-wirechat::dropdown-item>
    </span>
@endif
