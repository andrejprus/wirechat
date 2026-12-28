{{-- All chats, or those with the people of one of the viewer's own lists. --}}
<nav aria-label="{{ __('wirechat::lists.title') }}" dusk="contact-list-chips"
    class="flex shrink-0 items-center gap-1.5 overflow-x-auto border-b border-zinc-100 px-3 py-2 dark:border-zinc-800">
    <x-wirechat::button variant="plain" wire:click="showContactList(null)" aria-pressed="{{ $this->activeContactList() || $this->showingArchive() ? 'false' : 'true' }}"
        @class([
            'shrink-0 cursor-pointer rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500',
            'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' => ! $this->activeContactList() && ! $this->showingArchive(),
            'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => $this->activeContactList() || $this->showingArchive(),
        ])>
        {{ __('wirechat::lists.all') }}
    </x-wirechat::button>
    {{-- A list whose chip is hidden still shows while the chats are filtered by it. --}}
    @foreach ($this->contactListChips() as ['list' => $list, 'onPath' => $onPath])
        <x-wirechat::button variant="plain" wire:key="chip-{{ $list->id }}" wire:click="showContactList({{ $list->id }})" dusk="contact-list-chip-{{ $list->id }}"
            aria-pressed="{{ $onPath ? 'true' : 'false' }}"
            @class([
                'inline-flex max-w-44 shrink-0 cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500',
                'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' => $onPath,
                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => ! $onPath,
            ])>
            @if ($list->parent_id !== null)
                <x-wirechat::glyph name="next" bare class="size-3 text-zinc-400 rtl:-scale-x-100" />
            @endif
            <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" />
            <span class="truncate" dir="auto">{{ $list->name }}</span>
        </x-wirechat::button>
    @endforeach
    @if ($this->hasArchivedChats || $this->showingArchive())
        <x-wirechat::button variant="plain" wire:click="showArchive" dusk="chat-archive-chip" aria-pressed="{{ $this->showingArchive() ? 'true' : 'false' }}"
            @class([
                'inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-sm font-medium outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-primary-500',
                'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-white' => $this->showingArchive(),
                'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => ! $this->showingArchive(),
            ])>
            <x-wirechat::glyph name="archive" bare class="size-4 text-amber-600 dark:text-amber-400" />
            {{ __('wirechat::lists.archive') }}
        </x-wirechat::button>
    @endif
</nav>
