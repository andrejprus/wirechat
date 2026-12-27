// Livewire saves the first page's head for Back. Replaying a preload can
// fetch an already active shared module again. Keep the actual assets.
document.addEventListener('livewire:navigating', () => {
    document.head.querySelectorAll('link[data-chat-preload]').forEach(link => link.remove());
}, { once: true });
