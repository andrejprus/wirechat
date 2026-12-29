<?php

namespace Wirechat\Wirechat\Http\Resources\Ui;

/**
 * The foot of an open chat for its Vue screen: why nothing can be written, or what
 * the composer may take. These fields of the presenter's values and no others.
 */
final class ChatFooterResource
{
    /**
     * @param  array<string, mixed>  $footer  as ChatFooterPresenter gives it
     * @param  array{mediaAccept: string, fileAccept: string}  $accepts
     * @return array<string, mixed>
     */
    public static function from(array $footer, array $accepts, bool $drafted): array
    {
        $notice = ['canCompose' => $footer['canCompose'], 'notice' => $footer['footerNotice']];

        if (! $footer['canCompose']) {
            return $notice;
        }

        return $notice + [
            'splitLabels' => json_decode((string) $footer['splitLabels'], true),
            'emojiPicker' => $footer['hasEmojiPicker'],
            'floatingEmojiPicker' => $footer['floatingEmojiPicker'],
            'mediaUploads' => $footer['hasMediaUploads'],
            'singleAttachmentKind' => $footer['hasSingleAttachmentKind'],
            'uploads' => $footer['uploadOptions'],
            'accepts' => $accepts,
            'recorder' => $footer['recorderOptions'],
            'voiceRefused' => $footer['voiceRefused'],
            'recordingUnavailable' => $footer['recordingUnavailable'],
            'reportsActivity' => $footer['reportsActivity'],
            'drafted' => $drafted,
        ];
    }
}
