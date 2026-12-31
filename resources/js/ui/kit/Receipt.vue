<script setup lang="ts">
defineProps<{
    state: 'sent' | 'delivered' | 'read';
    conversation: number | string;
    /** Unix time of the message, by which presence knows how far it got. */
    sentAt: number | null;
    labels: Record<'sent' | 'delivered' | 'read', string>;
}>();
</script>

<template>
    <span class="wc-receipt" :data-wc-tick="conversation" :data-wc-sent="sentAt ?? ''" :data-state="state" dusk="message_receipt">
        <svg class="wc-receipt-one" viewBox="0 0 18 12" width="18" height="12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 6.5 8.5 10 15 2"/></svg>
        <svg class="wc-receipt-two" viewBox="0 0 18 12" width="18" height="12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.5 6.5 5 10l6.5-8"/><path d="M9 9.5l.8.5L16.5 2"/></svg>
        <span class="wc-receipt-sent"><span class="sr-only">{{ labels.sent }}</span></span>
        <span class="wc-receipt-delivered"><span class="sr-only">{{ labels.delivered }}</span></span>
        <span class="wc-receipt-read"><span class="sr-only">{{ labels.read }}</span></span>
    </span>
</template>
