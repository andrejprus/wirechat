<div class="h-[calc(100vh_-_8rem)] rounded-xl sm:h-[450px] max-h-[calc(100dvh-4rem)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-zinc-200 dark:border-zinc-700 overflow-y-auto overflow-x-hidden overscroll-contain">
    <x-wirechat::member-history-header :title="__('wirechat::chat.group.past_members.heading.label')" :title-id="'wc-title-'.$this->getId()"
        :search-label="__('wirechat::chat.group.past_members.inputs.search.placeholder')" />

    <div class="relative w-full p-2">
        <div wire:loading.delay wire:target="search" class="w-full"><x-wirechat::skeleton shape="rows" :count="4" /></div>
        <section wire:loading.delay.remove wire:target="search" class="my-4">
            @if ($pastMembers->isEmpty())
                <div class="flex min-h-32 items-center justify-center text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('wirechat::chat.group.past_members.labels.no_results') }}</p>
                </div>
            @else
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($pastMembers as $pastMember)

                        <x-wirechat::history-member :member="$pastMember->participantable" wire:key="past-member-{{ $pastMember->id }}">
                            <p class="text-sm text-gray-600 dark:text-gray-300">{{ match ($pastMember->pastMembershipReason()) {
                                'blocked' => __('wirechat::chat.group.past_members.labels.reason_blocked'),
                                'removed' => __('wirechat::chat.group.past_members.labels.reason_removed'),
                                default => __('wirechat::chat.group.past_members.labels.reason_left'),
                            } }}</p>
                            @if ($pastMember->pastMembershipAt()?->diffForHumans())
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('wirechat::chat.group.past_members.labels.at', ['time' => $pastMember->pastMembershipAt()?->diffForHumans()]) }}</p>
                            @endif
                        </x-wirechat::history-member>
                    @endforeach
                </ul>

                @if ($canLoadMore)
                    <x-wirechat::load-more :progress="$this->page" />
                @endif
            @endif
        </section>
    </div>
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
