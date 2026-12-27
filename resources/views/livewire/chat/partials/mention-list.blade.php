{{-- Filled by the browser while an @name is typed in the composer or in the edit box.
     `field` is the property the picked ids go to. --}}
<ul x-data="wirechatMentions" data-wc-mention-field="{{ $field }}" wire:ignore wire:key="mentions-{{ $field }}" x-cloak x-show="open.length" x-bind:id="listId" role="listbox" dusk="mention-list"
    aria-label="{{ __('wirechat::chat.mentions.label') }}"
    class="{{ $class }} max-h-56 overflow-y-auto rounded-xl border border-zinc-200 bg-white py-1 dark:border-zinc-700 dark:bg-zinc-800">
    <template x-for="(member, index) in open" :key="member.id">
        <li role="option" x-bind:id="optionId(index)" x-bind:aria-selected="index === active" x-text="member.name"
            x-on:mousedown.prevent x-on:click="pick(index)" x-on:mousemove="active = index"
            x-bind:class="index === active && 'bg-zinc-100 dark:bg-zinc-700'"
            class="cursor-pointer truncate px-4 py-2 text-sm text-zinc-900 dark:text-zinc-100"></li>
    </template>
</ul>
