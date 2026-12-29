<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;

/**
 * What a reply shows of the message it answers: above the composer while it is
 * written, and the photo or video of a quote in the history.
 */
class ReplyPreviewPresenter
{
    /**
     * The line, the picture and the excerpt above the composer. Without a chosen
     * message there is nothing to say of one.
     *
     * @param  mixed  $message  the message being replied to, or null
     * @param  Closure(): bool  $attachmentsHidden  asked only about a message with an attachment
     * @return array{replyPhoto: ?string, replyVideo: ?string, replyLabel: string, replyingTo: ?string, replyExcerpt: ?string}
     */
    public function present(
        Panel $panel,
        Conversation $conversation,
        Model|Authenticatable|null $viewer,
        mixed $message,
        Closure $attachmentsHidden,
    ): array {
        if (! $message instanceof Message) {
            return ['replyPhoto' => null, 'replyVideo' => null, 'replyLabel' => Attachment::previewLabel(null), 'replyingTo' => null, 'replyExcerpt' => null];
        }

        $photo = $video = null;

        if ($message->isAttachment()) {
            $message->loadMissing('attachment');
            $isVideo = (bool) $message->attachment?->isVideo();
            $hidden = $attachmentsHidden();
            $source = ($isVideo || $message->attachment?->isImage()) && ! $hidden
                ? $this->images([$message], $conversation, $panel)[$message->id] ?? null
                : null;
            [$photo, $video] = $isVideo ? [null, $source] : [$source, null];
            $label = Attachment::previewLabel($message->attachment, $hidden);
        } else {
            $label = Attachment::previewLabel(null);
        }

        return [
            'replyPhoto' => $photo,
            'replyVideo' => $video,
            'replyLabel' => $label,
            'replyingTo' => (string) ($message->ownedBy($viewer)
                ? __('wirechat::chat.labels.replying_to_yourself')
                : __('wirechat::chat.labels.replying_to', ['participant' => $message->sendable?->wirechat_name])),
            // A photo or video without words is shown, not named.
            'replyExcerpt' => filled($message->body) ? (string) $message->body : ($photo || $video ? null : $label),
        ];
    }

    /**
     * parent() deliberately retains quotes after deletion. Only expose media
     * from the viewer's scoped history, including parents outside this page.
     * One visibility query covers the whole window, even for repeated quotes.
     *
     * @param  iterable<Message>  $parents
     * @return array<int, string>
     */
    public function images(iterable $parents, Conversation $conversation, Panel $panel): array
    {
        $photos = [];
        foreach ($parents as $parent) {
            if (! $parent->trashed() && (string) $parent->conversation_id === (string) $conversation->getKey()
                && ($parent->attachment?->isImage() || $parent->attachment?->isVideo())) {
                $photos[$parent->id] = $parent->attachment;
            }
        }

        $images = [];
        if ($photos) {
            foreach ($conversation->messages()->whereKey(array_keys($photos))->pluck('id') as $id) {
                $attachment = $photos[$id];
                $url = $attachment->thumbnailUrl('small', $panel) ?? $attachment->url;
                if (filled($url)) {
                    $images[$id] = $url;
                }
            }
        }

        return $images;
    }
}
