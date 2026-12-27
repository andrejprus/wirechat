<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;

/** A composer preview can be rendered on its own, without the history or footer. */
final class ReplyPreview extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $message = $data['replyMessage'] ?? null;
        if (! $message instanceof Message || ! $message->isAttachment()) {
            return ['replyPhoto' => null, 'replyVideo' => null, 'replyLabel' => Attachment::previewLabel(null)];
        }

        $chat = $this->renderedBy($component, Chat::class);
        $message->loadMissing('attachment');
        $panel = $chat->panel();
        $source = null;
        $video = (bool) $message->attachment?->isVideo();
        $hidden = $chat->attachmentsHidden;
        if (($video || $message->attachment?->isImage()) && ! $hidden) {
            $source = self::images([$message], $chat->conversation, $panel)[$message->id] ?? null;
        }

        return ['replyPhoto' => $video ? null : $source, 'replyVideo' => $video ? $source : null, 'replyLabel' => Attachment::previewLabel($message->attachment, $hidden)];
    }

    /**
     * parent() deliberately retains quotes after deletion. Only expose media
     * from the viewer's scoped history, including parents outside this page.
     * One visibility query covers the whole window, even for repeated quotes.
     *
     * @param  iterable<Message>  $parents
     * @return array<int, string>
     */
    public static function images(iterable $parents, Conversation $conversation, Panel $panel): array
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
