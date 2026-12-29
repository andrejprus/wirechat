<?php

namespace Wirechat\Wirechat\Http\Resources\Ui;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\ViewerTime;
use Wirechat\Wirechat\Ui\Presenters\AttachmentPresenter;
use Wirechat\Wirechat\Ui\Presenters\MessageTextPresenter;

/**
 * The rows of an open chat for its Vue screen: these fields and no others. No model
 * leaves. What a row holds back, its Blade twin does not show either: a deleted
 * quote, a file held back from the viewer. An invite link is shown as it was typed,
 * in the text, but what opens it travels encrypted and never as an href.
 */
final class MessageRowResource
{
    /** @var array<string, array{name: string, avatarUrl: ?string}> by sender, asked once each */
    private array $senders = [];

    /**
     * @param  array<string, mixed>  $list  as ChatMessagesPresenter::present gives it
     * @param  array<string, mixed>  $options  the panel's message options
     */
    public function __construct(
        private readonly Panel $panel,
        private readonly Model $viewer,
        private readonly Conversation $conversation,
        private readonly array $list,
        private readonly array $options,
        private readonly bool $isGroup,
        private readonly bool $isPrivate,
        private readonly MessageTextPresenter $text,
        private readonly AttachmentPresenter $attachments,
    ) {}

    /**
     * @param  array<string, mixed>  $row  one of the list's message rows
     * @return array<string, mixed>
     */
    public function from(array $row): array
    {
        /** @var Message $message */
        $message = $row['message'];
        $mine = (bool) $row['belongsToAuth'];
        $common = [
            'id' => $message->getKey(),
            'mine' => $mine,
            'sentAt' => $message->created_at?->toIso8601String(),
            'startsRun' => $row['startsRun'],
            'startsUnread' => $row['startsUnread'],
        ];

        if ($row['service'] !== null) {
            return $common + ['service' => isset($row['service']['text'])
                ? ['text' => $row['service']['text']]
                : [
                    'pinned' => (int) ($row['service']['pinned'] ?? 0),
                    // The viewer's own pin reads "You pinned".
                    'by' => $mine ? null : $this->sender($message)['name'],
                ]];
        }

        $body = (string) $message->body;

        return $common + [
            'token' => $row['encryptedId'],
            'clock' => ViewerTime::clock($message->created_at),
            'sender' => ! $mine && ! $this->isPrivate ? $this->sender($message) : null,
            'emoji' => $row['isEmoji'] ? $body : null,
            'text' => $row['isEmoji'] || $body === '' ? null : $this->text($row, $message, $mine),
            'edited' => $message->isEdited(),
            'album' => $row['album'],
            'receipt' => $row['receipt'],
            'forwarded' => $row['forwardedFrom'] === null ? null : [
                'name' => $row['forwardedFrom']['name'] ?? __('wirechat::chat.labels.user'),
                'linked' => $row['forwardedFrom']['linked'] && $row['encryptedId'] !== null,
            ],
            'reply' => $this->reply($row),
            'attachment' => $this->attachment($row, $message),
            'needsReply' => $row['needsReply'],
            'important' => $row['isImportant'],
            'reactions' => array_map(static fn (array $group): array => [
                'emoji' => $group['emoji'],
                'count' => $group['reactions']->count(),
                'mine' => (bool) $group['reactedByAuth'],
                'names' => $group['reactorNames'],
            ], $row['reactionGroups']),
            'can' => [
                'reply' => $row['canReplyToMessage'],
                'quote' => $row['canQuoteMessage'],
                'copy' => $row['canCopyMessage'],
                'forward' => (bool) $row['canForwardMessage'],
                'select' => (bool) $row['canSelectMessage'],
                'pin' => (bool) $row['canPinMessage'],
                'unpin' => $row['canUnpinMessage'],
                'important' => (bool) $row['canMarkImportant'],
                'askReply' => $row['canAskForReply'],
                'removeReplyMark' => $row['canRemoveReplyMark'],
                'download' => (bool) $row['canDownloadAttachment'],
                'edit' => $row['canEditMessage'],
                'react' => $row['canReactToMessage'],
                'seeReactors' => (bool) $row['canSeeReactors'],
                'readInfo' => (bool) $row['canShowReadInfo'],
                'deleteForEveryone' => $row['canDeleteMessageForEveryone'],
                'deleteForMe' => $row['canDeleteMessageForMe'],
                'open' => (bool) $row['opensAttachment'],
            ],
            'deleteDialog' => $row['usesDeleteDialog'],
            // The host's entries, which stand in the menu where there is one.
            'entries' => $row['hasDropdownMessageActions'] ? $this->panel->messageMenuKeys($message, $mine) : [],
            'menu' => match (true) {
                ! $row['hasDropdownMessageActions'] => null,
                (bool) $row['hasSingleMessageAction'] => 'single',
                default => 'list',
            },
        ];
    }

    /** @return array{name: string, avatarUrl: ?string} */
    private function sender(Message $message): array
    {
        $sender = $message->sendable;

        return $this->senders[$sender ? $sender->getMorphClass().':'.$sender->getKey() : ''] ??= [
            'name' => (string) ($sender->wirechat_name ?? __('wirechat::chat.labels.user')),
            'avatarUrl' => $sender->wirechat_avatar_url ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function text(array $row, Message $message, bool $mine): array
    {
        $text = $this->text->present(
            $this->panel, $this->viewer, $message, $row['previousMessage'], $row['nextMessage'], $mine, $this->isGroup, $this->options,
        );
        $invite = $text['groupInvitePreview'];

        return [
            'segments' => array_map(static fn (array $segment): array => [
                'text' => $segment['text'],
                // An invite link opens through the encrypted address alone.
                'href' => $segment['is_link'] && ! $segment['is_invite'] ? $segment['href'] : null,
                'invite' => $segment['is_invite'] ? $segment['encrypted_invite_link'] : null,
                'mention' => ($segment['is_mention'] ?? false) ? ['own' => (bool) $segment['is_own']] : null,
            ], $text['segments']),
            'folds' => $text['folds'],
            'split' => $text['split'] === null ? null : [
                'part' => (int) ($text['split']['part'] ?? 0),
                'of' => (int) ($text['split']['of'] ?? 0),
            ],
            'sameAsPrevious' => $text['isSameAsPrevious'],
            'sameAsNext' => $text['isSameAsNext'],
            'senderName' => $text['senderName'],
            'invite' => $invite === null ? null : [
                'name' => $invite['name'],
                'coverUrl' => $this->list['hidesAttachments'] ? null : $invite['cover_url'],
                'link' => $text['encryptedInviteLink'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function reply(array $row): ?array
    {
        $parent = $row['parent'];

        if ($parent === null) {
            return null;
        }

        $reply = ['label' => $row['replyLabel']];

        // Nothing of a deleted original, not even which it was.
        if ($row['quotesDeleted']) {
            return $reply + ['deleted' => true];
        }

        // The original is named only where it can be jumped to: a quoted passage and a picture.
        if ($row['quote']) {
            return $reply + ['id' => $parent->getKey(), 'quote' => ['text' => $row['quote']['text'], 'offset' => $row['quote']['offset']]];
        }

        $photo = $this->list['replyPhotos'][$parent->getKey()] ?? null;

        if ($photo === null) {
            return $reply + ['text' => $this->list['quoteText']($parent)];
        }

        /** @var Attachment $file */
        $file = $parent->attachment;
        $note = $file->isVideoMessage();

        return $reply + [
            'id' => $parent->getKey(),
            'media' => [
                'url' => $photo,
                'video' => $file->isVideo(),
                'note' => $note,
                'name' => $file->original_name,
                'viewId' => $note ? null : $file->getKey(),
            ],
            'text' => filled($parent->body) ? $parent->body : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function attachment(array $row, Message $message): ?array
    {
        /** @var Attachment|null $file */
        $file = $row['attachment'];

        if ($file === null) {
            return null;
        }

        if ($this->list['hidesAttachments']) {
            return ['hidden' => true];
        }

        $id = $file->getKey();

        if ($file->isVoiceMessage() || $file->isVideoMessage()) {
            $recording = $this->attachments->recording($file);

            return [
                'kind' => $file->isVideoMessage() ? 'video_note' : 'voice',
                'id' => $id,
                'url' => $file->url,
                'name' => $file->original_name,
                'label' => $recording['attachmentLabel'],
                'duration' => $file->durationSeconds(),
                'durationLabel' => $recording['durationLabel'],
                'width' => $row['videoWidth'] > 0 ? $row['videoWidth'] : null,
                'height' => $row['videoHeight'] > 0 ? $row['videoHeight'] : null,
            ];
        }

        if ($file->isAudio()) {
            $duration = $file->durationSeconds();
            $sound = $this->attachments->audio($file->original_name, $file->url, $duration);

            return [
                'kind' => 'audio',
                'id' => $id,
                'url' => $file->url,
                'name' => $file->original_name,
                'duration' => $duration,
                'durationLabel' => $sound['durationLabel'],
                'waveform' => $sound['waveform'],
            ];
        }

        if ($file->isVideo()) {
            $duration = $file->durationSeconds();
            $video = $this->attachments->video($row['videoFrameOrientation'], $row['videoWidth'], $row['videoHeight'], $duration);

            return [
                'kind' => 'video',
                'id' => $id,
                'url' => $file->url,
                'width' => $row['videoWidth'] > 0 ? $row['videoWidth'] : null,
                'height' => $row['videoHeight'] > 0 ? $row['videoHeight'] : null,
                'portrait' => $video['isPortrait'],
                'duration' => $duration,
                'durationLabel' => $video['durationLabel'],
            ];
        }

        if ($file->isImage()) {
            $image = $this->attachments->image($this->panel, $file);
            $tags = empty($message->meta['mentions']) ? null : $this->attachments->photoTags($this->conversation, $this->viewer, $message);

            return [
                'kind' => 'image',
                'id' => $id,
                'url' => $image['imageSource'],
                'width' => $image['imageWidth'] > 0 ? $image['imageWidth'] : null,
                'height' => $image['imageHeight'] > 0 ? $image['imageHeight'] : null,
                'orientation' => $image['imageOrientation'],
                'frame' => $image['imageFrame'],
                'tags' => $tags === null || $tags['tags'] === [] ? null : [
                    'tags' => array_map(static fn (array $tag): array => [
                        'index' => $tag['index'],
                        'label' => $tag['label'],
                        'own' => $tag['own'],
                        'opens' => $tag['opens'],
                    ], $tags['tags']),
                    'token' => $tags['token'],
                ],
            ];
        }

        $names = $this->attachments->file($file);

        // A file is named to the browser only by its encrypted id.
        return [
            'kind' => 'file',
            'name' => $file->original_name,
            'extension' => $names['fileExtension'],
            'iconExtension' => $names['fileIconExtension'],
            'size' => $file->formatted_size,
            'token' => encrypt($id),
        ];
    }
}
