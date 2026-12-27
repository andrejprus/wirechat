<div class="h-[calc(100vh_-_8rem)] rounded-xl sm:h-[450px] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] dark:text-white border border-zinc-200 dark:border-zinc-700 overflow-y-auto overflow-x-hidden">
    <x-wirechat::member-history-header :title="__('wirechat::chat.group.banned_members.heading.label')" :title-id="'wc-title-'.$this->getId()"
        :search-label="__('wirechat::chat.group.banned_members.inputs.search.placeholder')" />

    <div class="relative w-full p-2">
        <section class="my-4">
            @if ($bannedMembers->isEmpty())
                <div class="flex min-h-32 items-center justify-center text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('wirechat::chat.group.banned_members.labels.no_results') }}</p>
                </div>
            @else
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($bannedMembers as $bannedMember)
                        <li class="py-4" wire:key="banned-member-{{ $bannedMember->id }}">
                            <div class="flex items-start gap-3">
                                <x-wirechat::avatar :src="$bannedMember->participantable?->wirechat_avatar_url" class="w-10 h-10 shrink-0" />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium">{{ $bannedMember->participantable?->wirechat_name }}</p>
                                    @if (filled($bannedMember->participantable?->wirechat_subtitle))
                                        <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                            {{ $bannedMember->participantable?->wirechat_subtitle }}</p>
                                    @endif
                                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('wirechat::chat.group.banned_members.labels.helper') }}</p>
                                </div>

                                <x-wirechat::button variant="plain"
                                    wire:click="liftBan({{ json_encode($bannedMember->id) }})"
                            wire:loading.attr="disabled"
                            wire:target="liftBan"
                                    wire:confirm="{{ __('wirechat::chat.group.banned_members.actions.lift_ban.confirmation_message', ['member' => $bannedMember->participantable?->wirechat_name]) }}"
                                    class="shrink-0 rounded-md px-3 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 hover:text-emerald-800 dark:text-emerald-400 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300">
                                    <x-wirechat::glyph name="unlock" />
                                    {{ __('wirechat::chat.group.banned_members.actions.lift_ban.label') }}
                                </x-wirechat::button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    <x-wirechat::live :config="$this->liveUpdatesConfig()" />
</div>
