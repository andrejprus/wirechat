<div class="w-[92vw] max-w-lg rounded-xl border border-[var(--wc-light-border)] dark:border-[var(--wc-dark-border)] bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)] p-6 text-gray-900 shadow-xl dark:text-white">
    @include('wirechat::livewire.scripts')
    <x-wirechat::modal-header :title="__('wirechat::chat.group.invite_link.show.heading.label')" :title-id="'wc-title-'.$this->getId()" />

    @if ($editing)
    <form wire:submit="saveLink" class="mt-6 space-y-5" novalidate dusk="invite-edit-form" wire:key="invite-edit-form">
        <div>
            <x-wirechat::input type="text" aria-label="{{ __('wirechat::chat.accessibility.link_name') }}" wire:model="name" maxlength="120" placeholder="{{ __('wirechat::chat.group.invite_link.create.inputs.name.placeholder') }}" dusk="invite-edit-name"
                class="wc-input w-full rounded-lg border border-[var(--wc-light-border)] bg-[var(--wc-light-primary)] px-4 py-3 text-base dark:border-[var(--wc-dark-border)] dark:bg-[var(--wc-dark-primary)]" />
            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ __('wirechat::chat.group.invite_link.create.inputs.name.helper_text') }}</p>
            @error('name')
                <x-wirechat::field-error class="mt-2">{{ $message }}</x-wirechat::field-error>
            @enderror
        </div>

        <x-wirechat::field :label="__('wirechat::chat.group.invite_link.create.sections.expiry.label')">
            <x-wirechat::select glyph="clock" wire:model="expiryPreset" dusk="invite-edit-expiry">
                @foreach ($expiryChoices as $value => $text)
                    <option value="{{ $value }}">{{ $text }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::field>
        @error('expiryPreset')
            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
        @enderror

        <x-wirechat::field :label="__('wirechat::chat.group.invite_link.create.sections.usage.label')">
            <x-wirechat::select glyph="users" wire:model="usagePreset" dusk="invite-edit-usage">
                @foreach ($usageChoices as $value => $text)
                    <option value="{{ $value }}">{{ $text }}</option>
                @endforeach
            </x-wirechat::select>
        </x-wirechat::field>
        @error('usagePreset')
            <x-wirechat::field-error>{{ $message }}</x-wirechat::field-error>
        @enderror

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-wirechat::button type="submit" variant="primary" full-width icon="check" wire:loading.attr="disabled" wire:target="saveLink" dusk="invite-edit-save">
                {{ __('wirechat::chat.group.invite_link.show.actions.save.label') }}
            </x-wirechat::button>
            <x-wirechat::button type="button" variant="outline" full-width icon="x" wire:click="cancelEdit" dusk="invite-edit-cancel">
                {{ __('wirechat::lists.cancel') }}
            </x-wirechat::button>
        </div>
    </form>
    @else
    <div class="mt-6 space-y-5">
        @if ($inviteUrl)
            <div class="rounded-xl border border-dashed border-[var(--wc-light-border)] p-4 dark:border-[var(--wc-dark-border)]">
                <p class="text-sm   text-gray-500 dark:text-gray-400">{{ __('wirechat::chat.group.invite_link.show.labels.link') }}</p>
                <p class="mt-3 break-all text-[var(--primary-600)] dark:text-[var(--primary-400)] text-sm">{{ $inviteUrl }}</p>
            </div>
        @endif

        <div class="rounded-xl border border-dashed border-[var(--wc-light-border)] p-4 dark:border-[var(--wc-dark-border)]">
            <p class="text-sm   text-gray-500 dark:text-gray-400">{{ __('wirechat::chat.group.invite_link.show.labels.created_by') }}</p>
            <div class="mt-3 flex items-center gap-3">
                <x-wirechat::avatar :src="$invite->createdBy?->wirechat_avatar_url" class="h-12 w-12" />
                <div>
                    <p class="font-medium">{{ $invite->createdBy?->wirechat_name ?: __('wirechat::chat.group.invite_link.show.labels.unknown') }}</p>
                    @if (filled($invite->createdBy?->wirechat_visible_subtitle))
                        <p class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $invite->createdBy?->wirechat_visible_subtitle }}</p>
                    @endif
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $createdAtLabel }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-wirechat::stat-tile :label="__('wirechat::chat.group.invite_link.show.labels.uses')" :value="$invite->usages" />
            <x-wirechat::stat-tile :label="__('wirechat::chat.group.invite_link.show.labels.limit')" :value="$invite->limit ?: __('wirechat::chat.group.invite_link.show.labels.unlimited')" />
            <x-wirechat::stat-tile :label="__('wirechat::chat.group.invite_link.show.labels.expires')" :value="$invite->expires_at?->diffForHumans() ?: __('wirechat::chat.group.invite_link.show.labels.never')" />
        </div>

        @if ($inviteUrl)
            <div class="grid grid-cols-1 max-h-fit gap-3 sm:grid-cols-2">
                <x-wirechat::actions.copy
                    :value="$inviteUrl"
                    :success-message="__('wirechat::chat.group.invite_link.show.messages.copied_success')"
                    :prompt-message="__('wirechat::chat.group.invite_link.show.messages.copy_prompt')"
                    class="w-full"
                >
                    <x-wirechat::button
                        type="button"
                        size="sm"
                        variant="default"
                        full-width icon="copy"
                    >
                        {{ __('wirechat::chat.group.invite_link.show.actions.copy_link.label') }}
                    </x-wirechat::button>
                </x-wirechat::actions.copy>

                @if ($canSendLink)
                    <x-wirechat::actions.open-modal
                        component="wirechat.chat.group.links.send"
                        :conversation="$conversation->id"
                        :panel="$this->panel"
                        :arguments="['invite' => $invite->id]"
                        class="w-full"
                    >
                        <x-wirechat::button
                            type="button"
                            variant="outline"
                            full-width icon="share"
                        >
                            {{ __('wirechat::chat.group.invite_link.show.actions.share_link.label') }}
                        </x-wirechat::button>
                    </x-wirechat::actions.open-modal>
                @endif
            </div>
        @endif

        @if ($canEditLink)
            <x-wirechat::button type="button" variant="outline" full-width icon="edit" wire:click="editLink" wire:loading.attr="disabled" wire:target="editLink" dusk="invite-edit">
                {{ __('wirechat::chat.group.invite_link.show.actions.edit.label') }}
            </x-wirechat::button>
        @endif

        @if ($canRevokeLink)
            <x-wirechat::button variant="plain" wire:click="revokeLink" data-wc-danger wire:loading.attr="disabled" wire:target="revokeLink" wire:confirm="{{ __('wirechat::chat.group.invite_link.show.messages.revoke_confirmation') }}"
                class="inline-flex w-full items-center justify-center rounded-xl border border-red-200 px-4 py-3 text-sm font-medium text-red-600 dark:text-red-400 dark:border-red-900/60" icon="trash">
                {{ __('wirechat::chat.group.invite_link.show.actions.revoke.label') }}
            </x-wirechat::button>
        @endif
    </div>
    @endif
</div>
