{{-- What stands above or in place of the composer. --}}
@if ($canRespondToMessageRequest)
    <div class="border-t border-zinc-200 bg-zinc-50 px-4 py-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ __('wirechat::chat.message_request.labels.heading') }}
                </h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('wirechat::chat.message_request.labels.description') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <x-wirechat::button
                    variant="plain"
                    wire:click="dismissMessageRequest"
                    class="wc-gradient-neutral inline-flex items-center justify-center rounded-full border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    icon="x"
                >
                    {{ __('wirechat::chat.message_request.actions.dismiss.label') }}
                </x-wirechat::button>

                <x-wirechat::button
                    variant="plain"
                    wire:click="acceptMessageRequest"
                    class="wc-gradient inline-flex items-center justify-center rounded-full bg-zinc-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                    icon="check"
                >
                    {{ __('wirechat::chat.message_request.actions.accept.label') }}
                </x-wirechat::button>
            </div>
        </div>
    </div>
@elseif (! $canCompose)
    <div @if ($selfReadOnly && ! $conversation->isGroup()) dusk="self-read-only" @endif
        class="dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] w-full px-4 text-center text-gray-600 dark:text-gray-200 justify-center text-sm flex py-4">
        @if ($conversation->isGroup())
            {{ __('wirechat::chat.labels.only_admins_can_send') }}
        @elseif ($selfReadOnly)
            {{ __('wirechat::chat.labels.self_read_only') }}
        @else
            {{ __('wirechat::chat.messages.replies_unavailable') }}
        @endif
    </div>
@elseif ($hasPendingOutgoingMessageRequest)
    <div class="border-t border-b border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
        {{ __('wirechat::chat.message_request.labels.outgoing_notice') }}
    </div>
@endif
