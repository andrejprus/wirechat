{{-- One PIN field. It has no wire:model: the digits are sent once and never kept in the page. --}}
<x-wirechat::field :label="$label">
    <x-wirechat::input type="password" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" autocomplete="off" required
        :autofocus="$autofocus ?? false" data-1p-ignore data-lpignore="true" x-on:input="digits($event)" class="wc-input wc-pin w-full rounded-lg border border-zinc-200 bg-inherit p-2 outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-zinc-700 dark:text-white" />
</x-wirechat::field>
