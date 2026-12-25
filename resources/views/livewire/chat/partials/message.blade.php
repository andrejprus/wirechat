@use('Wirechat\Wirechat\Facades\Wirechat')


@php

   $isSameAsNext = (bool) ($nextMessage && $message?->sendable?->is($nextMessage?->sendable));
   $isNotSameAsNext = !$isSameAsNext;
   $isSameAsPrevious = (bool) ($previousMessage && $message?->sendable?->is($previousMessage?->sendable));
   $isNotSameAsPrevious = !$isSameAsPrevious;
   $groupInvitePreview = $message?->groupInvitePreview($this->panel());
   $inviteToken = $groupInvitePreview['token'] ?? null;
   $encryptedInviteLink = $inviteToken !== null ? encrypt($inviteToken) : null;
   $canParseMessageUrls = $this->panel()->canParseMessageUrls();
   $body = (string) ($message?->body ?? '');
   $segments = ($canParseMessageUrls && Wirechat::containsLink($body))
        ? Wirechat::linkifyMessage($body)
        : [[
            'text' => $body,
            'href' => null,
            'is_link' => false,
        ]];
   $hasVisibleSenderName = ! $belongsToAuth && $isGroup && $isNotSameAsPrevious;
   $hasSolidColorTone = $this->panel()->hasSolidColorTone();
   $messageTextClasses = 'whitespace-pre-wrap tracking-normal wrap-anywhere font-normal text-base dark:text-white lg:tracking-normal';
@endphp

<div

@class([
    'flex max-w-fit flex-col flex-wrap rounded-[1.25rem] px-3 py-2 text-[15px]',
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
        'text-[var(--wc-brand-primary)] dark:text-[var(--primary-400)]',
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

<pre
    dusk="message-text"
    class="{{ $messageTextClasses }}"
    style="font-family: inherit;">@foreach ($segments as $segment)@if ($segment['is_link'])@php
                    $isInviteLink = $message?->isGroupInviteLink((string) $segment['href'], $this->panel()) === true;
                    $encryptedSegmentInviteLink = $isInviteLink ? encrypt($segment['href']) : null;
                @endphp@if ($isInviteLink)<button
                dusk="message-invite-action"
                type="button"
                data-invite-link="true"
                wire:click="handleOpenChat(@js($encryptedSegmentInviteLink))"
                @class([
                    'inline cursor-pointer appearance-none border-0 bg-transparent p-0 text-left font-[inherit] underline tracking-normal wrap-anywhere text-base lg:tracking-normal',
                    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
                    'dark:text-white' => ! ($belongsToAuth && $hasSolidColorTone),
                ])>{{ $segment['text'] }}</button>@else<a
                dusk="message-link"
                target="_blank"
                rel="noopener noreferrer"
                @class([
                    'underline tracking-normal wrap-anywhere text-base lg:tracking-normal',
                    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
                    'dark:text-white' => ! ($belongsToAuth && $hasSolidColorTone),
                ])
                href="{{ $segment['href'] }}">{{ $segment['text'] }}</a>@endif@else{{ $segment['text'] }}@endif@endforeach</pre>

{{-- Display the created time based on different conditions --}}
<span
    data-wirechat-timestamp="{{ $message?->created_at?->toIso8601String() }}"
@class([
    'ml-auto text-[11px]',
    'text-gray-700 dark:text-gray-300' => !$belongsToAuth,
    'text-white/90' => $belongsToAuth && $hasSolidColorTone,
    'text-zinc-700 dark:text-white/90' => $belongsToAuth && ! $hasSolidColorTone,
])>
    @php
        // If the message was created today, show only the time (e.g., 1:00 AM)
        echo $message?->created_at?->format('H:i');
    @endphp
</span>

@if ($groupInvitePreview)
    <button
        type="button"
        dusk="group-invite-action"
        wire:click="handleOpenChat(@js($encryptedInviteLink))"
        data-invite-link="true"
        @class([
            'mt-2 -mx-3 -mb-1 block border-t px-4 py-2 text-center text-sm font-semibold transition hover:opacity-95',
            'border-white/20 text-white/90' => $belongsToAuth && $hasSolidColorTone,
            'border-zinc-900/10 text-zinc-800 dark:border-white/20 dark:text-white/90' => $belongsToAuth && ! $hasSolidColorTone,
            'border-[var(--wc-light-border)] text-[var(--primary-500)] dark:border-[var(--wc-dark-border)] dark:text-[var(--primary-300)]' => ! $belongsToAuth,
        ])>
        {{ __('wirechat::chat.group.invite_message.actions.view_group.label') }}
    </button>
@endif
</div>
