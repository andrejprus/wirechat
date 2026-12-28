<div

@class([
    'wc-shadow flex max-w-fit flex-col rounded-[1.25rem] px-3 py-2 text-[15px]',
    'wc-primary-tone-bg' => $belongsToAuth,
    'font-normal' => $belongsToAuth,
    'font-[420] text-black bg-[var(--wc-light-secondary)] dark:bg-[var(--wc-dark-secondary)] dark:text-white' => !$belongsToAuth,

    // Corners tighten on the sender's side where messages of one run touch
    'rounded-tr-md' => ($isSameAsPrevious && $belongsToAuth),
    'rounded-br-md' => ($isSameAsNext && $belongsToAuth),
    'rounded-tl-md' => ($isSameAsPrevious && !$belongsToAuth),
    'rounded-bl-md' => ($isSameAsNext && !$belongsToAuth),
])
>
@if (!$belongsToAuth && $isGroup)
<div
    dusk="message-sender-name"
    @class([
        'max-w-60 truncate shrink-0 text-xs font-normal leading-tight',
        'text-[var(--primary-600)] dark:text-[var(--primary-400)]',
        // Hide sender name if the previous message is from the same user
        'hidden' => $isSameAsPrevious
    ])>
    {{ $message?->user?->wirechat_name ?? __('wirechat::chat.labels.user') }}
</div>
@endif

@if ($groupInvitePreview)
    @include('wirechat::livewire.chat.partials.group-invite', [
        'preview' => $groupInvitePreview,
        'belongsToAuth' => $belongsToAuth,
        'hasVisibleSenderName' => $hasVisibleSenderName,
        'hasSolidColorTone' => $hasSolidColorTone,
    ])
@endif

@if ($folds)
<div x-data="wirechatClamp" class="wc-clamp" x-bind:data-open="open ? 'true' : 'false'" data-open="false">
@endif
<pre
    dusk="message-text"
    data-wc-text
    class="wc-message-text [font-family:inherit] whitespace-pre-wrap tracking-normal wrap-anywhere font-normal text-base dark:text-white lg:tracking-normal">@foreach ($segments as $segment)@if ($segment['is_link'])@if ($segment['is_invite'])<x-wirechat::button
                variant="plain"
                dusk="message-invite-action"
                data-invite-link="true"
                data-wc-invite-token="{{ $segment['encrypted_invite_link'] }}"
                wire:click="handleOpenChat($event.currentTarget.dataset.wcInviteToken)"
                @class([
                    'inline cursor-pointer appearance-none border-0 bg-transparent p-0 text-left font-[inherit] underline tracking-normal wrap-anywhere text-base lg:tracking-normal',
                    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
                    'dark:text-white' => ! ($belongsToAuth && $hasSolidColorTone),
                ])>{{ $segment['text'] }}</x-wirechat::button>@else<x-wirechat::link
                dusk="message-link"
                target="_blank"
                rel="noopener noreferrer nofollow"
                @class([
                    'underline tracking-normal wrap-anywhere text-base lg:tracking-normal',
                    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
                    'dark:text-white' => ! ($belongsToAuth && $hasSolidColorTone),
                ])
                href="{{ $segment['href'] }}">{{ $segment['text'] }}</x-wirechat::link>@endif@elseif($segment['is_mention'] ?? false)<span
                data-wc-mention
                @class([
                    'font-semibold',
                    'text-white' => $belongsToAuth && $hasSolidColorTone,
                    'text-[var(--primary-700)] dark:text-[var(--primary-300)]' => ! ($belongsToAuth && $hasSolidColorTone),
                    'rounded bg-amber-200/70 px-0.5 dark:bg-amber-400/25' => $segment['is_own'],
                ])>{{ $segment['text'] }}</span>@else{{ $segment['text'] }}@endif@endforeach</pre>
@if ($folds)
    <x-wirechat::button variant="plain" dusk="message-fold" data-wc-unfolds x-on:click="toggle()" x-bind:aria-expanded="open" aria-expanded="false" class="wc-clamp-toggle">
        <span x-show="!open">{{ __('wirechat::splitting.show_more') }}</span>
        <span x-show="open" x-cloak>{{ __('wirechat::splitting.show_less') }}</span>
    </x-wirechat::button>
</div>
@endif

{{-- Display the created time based on different conditions --}}
<span
@class([
    'ml-auto text-[11px]',
    'text-gray-700 dark:text-gray-300' => !$belongsToAuth,
    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
    'text-zinc-700 dark:text-white/90' => $belongsToAuth && ! $hasSolidColorTone,
    'flex items-center justify-end gap-1',
])>
    @if ($split)
        <span dusk="message_part" title="{{ __('wirechat::splitting.part_title', ['part' => $split['part'], 'total' => $split['of']]) }}">{{ __('wirechat::splitting.part', ['part' => $split['part'], 'total' => $split['of']]) }}</span>
    @endif
    @if ($message?->isEdited())
        <span dusk="message_edited">{{ __('wirechat::chat.labels.edited') }}</span>
    @endif
    <span data-wirechat-timestamp="{{ $message?->created_at?->toIso8601String() }}">{{ $clock }}</span>
    @if ($receipt ?? null)
        <x-wirechat::receipt :state="$receipt" :conversation="$conversation->getKey()" :sent="$message->created_at" @class(['wc-receipt-solid' => $hasSolidColorTone]) />
    @endif
</span>

@if ($groupInvitePreview)
    <x-wirechat::button
        variant="plain"
        dusk="group-invite-action"
        icon="users"
        data-wc-invite-token="{{ $encryptedInviteLink }}"
        wire:click="handleOpenChat($event.currentTarget.dataset.wcInviteToken)"
        data-invite-link="true"
        @class([
            'mt-2 -mx-3 -mb-1 block border-t px-4 py-2 text-center text-sm font-semibold transition hover:underline',
            'border-white/20 text-white/90' => $belongsToAuth && $hasSolidColorTone,
            'border-zinc-900/10 text-zinc-800 dark:border-white/20 dark:text-white/90' => $belongsToAuth && ! $hasSolidColorTone,
            'border-[var(--wc-light-border)] text-[var(--primary-600)] dark:border-[var(--wc-dark-border)] dark:text-[var(--primary-300)]' => ! $belongsToAuth,
        ])>
        {{ __('wirechat::chat.group.invite_message.actions.view_group.label') }}
    </x-wirechat::button>
@endif
</div>
