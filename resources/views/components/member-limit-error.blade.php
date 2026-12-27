<div x-data="wirechatMemberLimit"
    x-on:show-member-limit-error.window="warn($event)"
    class="mx-auto">
    @include('wirechat::livewire.scripts')
    <x-wirechat::field-error role="status" x-transition x-cloak x-show="showError">{{ $slot }}</x-wirechat::field-error>
</div>
