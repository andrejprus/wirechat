<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Mentions;
use Wirechat\Wirechat\Support\ViewerTime;

/**
 * What the text bubble of one message shows. The caller gives a message of a chat the
 * viewer may see, with its neighbours of the same day.
 *
 * `segments` is the body cut into plain text, links, mentions and invite links; an
 * invite link and the token of an invite are encrypted, as the browser gets them.
 * `senderName` is set only for another member of a group.
 */
class MessageTextPresenter
{
    /**
     * @param  array<string, mixed>  $options  the panel's message options; `canParseMessageUrls` and `hasSolidColorTone` are read
     * @return array<string, mixed>
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        ?Message $message,
        ?Message $previous,
        ?Message $next,
        bool $belongsToViewer,
        bool $inGroup,
        array $options,
    ): array {
        $sameSender = fn (?Message $other): bool => (bool) ($other && $message?->sendable?->is($other->sendable));

        $isSameAsNext = $sameSender($next);
        $isSameAsPrevious = $sameSender($previous);

        $groupInvitePreview = $message?->groupInvitePreview($panel);
        $inviteToken = $groupInvitePreview['token'] ?? null;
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

        $segments = Mentions::mark($segments, $message?->meta['mentions'] ?? null, $viewer);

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
            'sentAt' => $message?->created_at?->toIso8601String(),
            'edited' => (bool) $message?->isEdited(),
            'segments' => $segments,
            'senderName' => ! $belongsToViewer && $inGroup
                ? (string) ($message?->user->wirechat_name ?? __('wirechat::chat.labels.user'))
                : null,
            'hasVisibleSenderName' => ! $belongsToViewer && $inGroup && ! $isSameAsPrevious,
            'hasSolidColorTone' => $options['hasSolidColorTone'],
        ];
    }
}
