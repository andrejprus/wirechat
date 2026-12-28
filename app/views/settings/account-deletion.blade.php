<section data-wc-setting="account-deletion" tabindex="-1" aria-labelledby="wc-delete-title-{{ $this->getId() }}"
    class="space-y-3 text-start" dusk="settings-account-deletion">
    <h3 id="wc-delete-title-{{ $this->getId() }}" class="wc-settings-label">
        {{ __('account::removal.title') }}
    </h3>
    <div class="wc-settings-group divide-y divide-zinc-100 dark:divide-zinc-800">
        @unless ($pending)
            <div class="space-y-2 px-4 py-3">
                <p id="wc-delete-help-{{ $this->getId() }}" class="text-[13px] leading-5 text-zinc-600 dark:text-zinc-400">
                    {{ __('account::removal.ask_deletion_help') }}
                </p>
                <x-wirechat::button variant="secondary" icon="trash" dusk="request-account-deletion"
                    wire:click="requestDeletion" wire:loading.attr="disabled" wire:target="requestDeletion"
                    data-wc-danger wire:confirm="{{ __('account::removal.confirm_request') }}"
                    aria-describedby="wc-delete-help-{{ $this->getId() }}"
                    class="min-h-11 w-full !whitespace-normal !text-red-700 dark:!text-red-400">
                    {{ __('account::removal.ask_deletion') }}
                </x-wirechat::button>
                @error('deletion')
                    <x-wirechat::field-error role="alert">{{ $message }}</x-wirechat::field-error>
                @enderror
            </div>
        @endunless
        <div aria-live="polite" aria-atomic="true">
            @if ($requests->isNotEmpty())
                <ul class="divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @foreach ($requests as $entry)
                        <li wire:key="account-deletion-{{ $entry['id'] }}" class="space-y-1 px-4 py-3">
                            <p class="font-medium">{{ __('account::removal.request_states.'.$entry['status']) }}</p>
                            <p class="text-[13px] text-zinc-600 dark:text-zinc-400">
                                {{ $entry['sent'] }}
                                @if ($entry['due'])
                                    · {{ __('account::removal.due', ['date' => $entry['due']]) }}
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
