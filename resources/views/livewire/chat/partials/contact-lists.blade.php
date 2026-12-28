{{-- Which of the viewer's own lists the person of this chat is in. Nobody else sees this. --}}
<x-wirechat::info.card dusk="info-contact-lists">
    @forelse ($contactLists as $list)
        <x-wirechat::info.row wire:key="info-list-{{ $list->id }}" wire:click="toggleContactList({{ $list->id }})" wire:loading.attr="disabled"
            wire:target="toggleContactList" aria-pressed="{{ in_array($list->id, $listedIn, true) ? 'true' : 'false' }}">
            <x-wirechat::list-mark :icon="$list->icon" :colour="$list->colour" />
            <span class="min-w-0 flex-1 truncate" dir="auto">{{ $list->name }}</span>
            <x-wirechat::glyph name="check" @class(['text-wc-brand', 'invisible' => ! in_array($list->id, $listedIn, true)]) />
        </x-wirechat::info.row>
    @empty
        <x-wirechat::actions.open-chats-drawer component="wirechat.chats.lists" :widget="$this->isWidget()" :panel="$this->panel">
            <x-wirechat::info.row>
                <x-wirechat::glyph name="list" />
                {{ __('wirechat::lists.title') }}
            </x-wirechat::info.row>
        </x-wirechat::actions.open-chats-drawer>
    @endforelse
</x-wirechat::info.card>
