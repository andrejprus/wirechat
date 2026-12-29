<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MediaDuration;
use Wirechat\Wirechat\Support\MediaFrame;
use Wirechat\Wirechat\Support\Waveform;

/**
 * How the photos, videos, sounds and files of a chat are shown. The caller has
 * checked that the viewer may see them: where attachments are held back from the
 * viewer, nothing here is asked about one.
 */
class AttachmentPresenter
{
    /**
     * The frame reserves the shape of the image before it has loaded.
     *
     * @return array{imageWidth: int, imageHeight: int, imageOrientation: string, imageFrame: ?string, imageSource: ?string}
     */
    public function image(Panel $panel, ?Attachment $attachment): array
    {
        return MediaFrame::image($attachment) + [
            'imageSource' => $attachment?->thumbnailUrl('large', $panel) ?? $attachment?->url,
        ];
    }

    /**
     * What a file is called by its ending; the second spelling fits the icon.
     *
     * @return array{fileExtension: string, fileIconExtension: string}
     */
    public function file(Attachment $attachment): array
    {
        $extension = str($attachment->extension ?: 'file')->upper()->toString();

        return [
            'fileExtension' => $extension,
            'fileIconExtension' => str($extension)->limit(4, '')->toString(),
        ];
    }

    /** @return array{isPortrait: bool, durationLabel: string} */
    public function video(mixed $frameOrientation, mixed $width, mixed $height, mixed $duration): array
    {
        return [
            'isPortrait' => MediaFrame::isPortraitVideo($frameOrientation, $width, $height),
            'durationLabel' => $duration ? MediaDuration::label((int) $duration) : '',
        ];
    }

    /**
     * A sound file shows its title and a line, one without a title a waveform.
     *
     * @return array{waveform: list<int>, durationLabel: string}
     */
    public function audio(mixed $name, mixed $source, mixed $duration): array
    {
        return [
            'waveform' => $name ? [] : Waveform::bars((string) $source),
            'durationLabel' => $duration ? MediaDuration::label((int) $duration) : '',
        ];
    }

    /**
     * A recorded voice or video message, which goes by its kind, not by its file name.
     *
     * @return array{attachmentLabel: string, durationLabel: string}
     */
    public function recording(?Attachment $attachment): array
    {
        $duration = $attachment?->durationSeconds();

        return [
            'attachmentLabel' => Attachment::previewLabel($attachment),
            'durationLabel' => $duration ? MediaDuration::label($duration) : '',
        ];
    }

    /**
     * The people named on a sent photo. The token is the message's, encrypted, and
     * only where somebody is named.
     *
     * @return array{tags: list<array{index: int, label: string, own: bool, opens: bool}>, token: ?string}
     */
    public function photoTags(Conversation $conversation, Model|Authenticatable|null $viewer, Message $message): array
    {
        // In a private chat the other person's name would lead to the chat already open.
        $opens = $viewer !== null && $conversation->isGroup() && Access::createChats($viewer);
        $tags = [];

        foreach ((array) ($message->meta['mentions'] ?? []) as $index => $mention) {
            if (! is_int($index) || ! is_string($mention['label'] ?? null)) {
                continue;
            }

            $own = $viewer instanceof Model && ($mention['type'] ?? null) === $viewer->getMorphClass()
                && (string) ($mention['id'] ?? '') === (string) $viewer->getKey();
            $tags[] = ['index' => $index, 'label' => $mention['label'], 'own' => $own, 'opens' => $opens && ! $own];
        }

        return ['tags' => $tags, 'token' => $tags === [] ? null : encrypt($message->id)];
    }

    /**
     * Where the media viewer of a chat reads, or null where it has nothing to show.
     *
     * @return array{viewer: array{url: string, conversation: string, position: string}|null, canDownload: bool}
     */
    public function mediaViewer(Panel $panel, Conversation $conversation, bool $attachmentsHidden): array
    {
        $route = "wirechat.media.{$panel->getId()}";

        return [
            'viewer' => Route::has($route) && ! $attachmentsHidden ? [
                'url' => route($route, ['conversation' => $conversation->getKey()], false),
                'conversation' => (string) $conversation->getKey(),
                'position' => (string) __('wirechat::media.position'),
            ] : null,
            'canDownload' => $panel->hasDownloadAttachmentAction(),
        ];
    }
}
