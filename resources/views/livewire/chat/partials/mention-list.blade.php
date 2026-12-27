{{-- Filled by the browser while an @name is typed in the composer or in the edit box.
     `field` is the property the picked ids go to. --}}
<ul x-data="wirechatMentions" data-wc-mention-field="{{ $field }}" wire:ignore wire:key="mentions-{{ $field }}" x-cloak x-show="open.length" x-bind:id="listId" role="listbox" dusk="mention-list"
    aria-label="{{ __('wirechat::chat.mentions.label') }}"
    class="{{ $class }} max-h-56 overflow-y-auto rounded-xl border border-zinc-200 bg-white py-1 dark:border-zinc-700 dark:bg-zinc-800">
    <template x-for="(member, index) in open" :key="member.id">
        <li role="option" x-bind:id="optionId(index)" x-bind:aria-selected="index === active"
            x-on:mousedown.prevent x-on:click="pick(index)" x-on:mousemove="active = index"
            x-bind:class="index === active && 'bg-zinc-100 dark:bg-zinc-700'"
            class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-1.5">
            <img x-show="member.avatar" x-bind:src="member.avatar || ''" alt="" class="size-8 shrink-0 rounded-full object-cover">
            <span x-show="!member.avatar" aria-hidden="true" class="size-8 shrink-0 overflow-hidden rounded-full bg-zinc-200 text-zinc-400 dark:bg-zinc-600 dark:text-zinc-300">
                <svg class="size-full" fill="currentColor" viewBox="0 0 24 24"><path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm text-zinc-900 dark:text-zinc-100" dir="auto" x-text="member.name"></span>
                <span x-show="member.username" class="block truncate text-start text-xs text-zinc-500 dark:text-zinc-400" dir="ltr" x-text="'@' + member.username"></span>
            </span>
        </li>
    </template>
</ul>
