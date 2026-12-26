<div x-data="wirechatMemberLimit"
    x-on:show-member-limit-error.window="warn($event)"
    class="text-red-600 dark:text-red-400 text-sm mx-auto" role="status">
    @include('wirechat::livewire.scripts')
    <span x-transition x-cloak x-show="showError">{{ $slot }}</span>
</div>
