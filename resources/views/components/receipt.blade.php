{{-- One tick: sent. Two: delivered. Two in the brand colour: read. The heartbeat moves it forward. --}}
@props(['state' => 'sent', 'conversation', 'sent' => null])
<span {{ $attributes->class('wc-receipt') }} data-wc-tick="{{ $conversation }}" data-wc-sent="{{ $sent?->getTimestamp() }}" data-state="{{ $state }}" dusk="message_receipt">
    <svg class="wc-receipt-one" viewBox="0 0 18 12" width="18" height="12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 6.5 8.5 10 15 2"/></svg>
    <svg class="wc-receipt-two" viewBox="0 0 18 12" width="18" height="12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.5 6.5 5 10l6.5-8"/><path d="M9 9.5l.8.5L16.5 2"/></svg>
    @foreach (['sent', 'delivered', 'read'] as $label)
        <span class="wc-receipt-{{ $label }}"><span class="sr-only">{{ __('wirechat::presence.receipts.'.$label) }}</span></span>
    @endforeach
</span>
