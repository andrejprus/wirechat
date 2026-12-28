{{-- The application's account menu, where the chat screens leave room for it. --}}
<div data-wc-account class="{{ $class ?? '' }}">
    <livewire:app.account-menu :panel="$panel" :widget="$widget ?? false" :key="'account-'.$spot" />
</div>
