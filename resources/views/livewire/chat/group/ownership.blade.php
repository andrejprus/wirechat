<x-wirechat::settings-page :title="__('wirechat::ownership.title')" :title-id="'wc-title-'.$this->getId()" close="closeChatDrawer">
    <div class="wc-settings-body">
    <section class="wc-settings-group flex flex-col gap-3 p-4">
        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::ownership.hint') }}</p>

        <x-wirechat::search-input :label="__('wirechat::chat.group.members.inputs.search.placeholder')" id="{{ $this->getId() }}-owner-search"
            class="w-auto bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]" />

        @if ($memberRows === [])
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::ownership.nobody') }}</p>
        @else
            <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
            <ul wire:loading.delay.remove wire:target="search" class="flex flex-col">
                @foreach ($memberRows as ['id' => $id, 'name' => $name, 'avatar' => $avatar, 'eligible' => $eligible])
                    <li wire:key="owner-candidate-{{ $id }}" class="flex min-h-14 items-center gap-3 py-2">
                        <x-wirechat::avatar :src="$avatar" class="size-10 shrink-0" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ $name }}</span>
                            @unless ($eligible)
                                <span class="block text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::ownership.ineligible') }}</span>
                            @endunless
                        </span>
                        @if ($eligible)
                            <x-wirechat::button icon="user" variant="outline" size="sm" class="shrink-0" dusk="make_owner_{{ $id }}" wire:click="makeOwner({{ $id }})"
                                data-wc-danger wire:confirm="{{ __('wirechat::ownership.confirm', ['name' => $name]) }}" wire:loading.attr="disabled" wire:target="makeOwner">
                                {{ __('wirechat::ownership.make') }}
                            </x-wirechat::button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($hasMore)
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('wirechat::ownership.search_more') }}</p>
        @endif
    </section>
    </div>
</x-wirechat::settings-page>
