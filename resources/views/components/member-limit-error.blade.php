<div x-data="{
        showError: false,
        timer: null,
        warn() {
            clearTimeout(this.timer);
            this.showError = true;
            this.timer = setTimeout(() => { this.showError = false }, 1500);
        },
        destroy() {
            clearTimeout(this.timer);
        }
    }"
    x-on:show-member-limit-error.window="if ($event.target === $wire.$el || $event.target === window) warn()"
    class="text-red-600 dark:text-red-400 text-sm mx-auto" role="status">
    <span x-transition x-cloak x-show="showError">{{ $slot }}</span>
</div>
