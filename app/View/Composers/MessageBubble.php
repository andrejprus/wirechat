<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\ViewerTime;

/**
 * livewire.chat.partials.message: the text bubble of one message.
 */
class MessageBubble extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $panel = $component->panel();
        $message = $data['message'] ?? null;
        $sameSender = fn ($other): bool => (bool) ($other && $message?->sendable?->is($other->sendable));

        $isSameAsNext = $sameSender($data['nextMessage'] ?? null);
        $isSameAsPrevious = $sameSender($data['previousMessage'] ?? null);

        $groupInvitePreview = $message?->groupInvitePreview($panel);
        $inviteToken = $groupInvitePreview['token'] ?? null;
        $options = $component->messageOptions;
        $canParseMessageUrls = $options['canParseMessageUrls'];
        $body = (string) $message?->body;

        $segments = ($canParseMessageUrls && Wirechat::containsLink($body))
            ? Wirechat::linkifyMessage($body)
            : [['text' => $body, 'href' => null, 'is_link' => false]];

        foreach ($segments as $index => $segment) {
            $isInviteLink = $segment['is_link'] && $message?->isGroupInviteLink((string) $segment['href'], $panel) === true;
            $segments[$index]['is_invite'] = $isInviteLink;
            $segments[$index]['encrypted_invite_link'] = $isInviteLink ? encrypt($segment['href']) : null;
        }

        $segments = Mentions::mark($segments, $message?->meta['mentions'] ?? null, $component->auth);

        // Deleting a part leaves the others their numbers, which is what they were sent as.
        $split = data_get($message?->meta, 'split');
        // Decided here, not measured in the browser, so that the history does not move.
        $folds = $panel->hasMessageSplitting() && (mb_strlen($body) > 1500 || substr_count($body, "\n") >= 20);

        return [
            'split' => is_array($split) ? $split : null,
            'folds' => $folds,
            'isSameAsNext' => $isSameAsNext,
            'isNotSameAsNext' => ! $isSameAsNext,
            'isSameAsPrevious' => $isSameAsPrevious,
            'isNotSameAsPrevious' => ! $isSameAsPrevious,
            'groupInvitePreview' => $groupInvitePreview,
            'inviteToken' => $inviteToken,
            'encryptedInviteLink' => $inviteToken !== null ? encrypt($inviteToken) : null,
            'canParseMessageUrls' => $canParseMessageUrls,
            'body' => $body,
            'clock' => ViewerTime::clock($message?->created_at),
            'segments' => $segments,
            'hasVisibleSenderName' => ! $data['belongsToAuth'] && $data['isGroup'] && ! $isSameAsPrevious,
            'hasSolidColorTone' => $options['hasSolidColorTone'],
        ];
    }
}
