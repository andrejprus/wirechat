<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;

/**
 * chat.partials.pinned-bar.
 */
class PinnedBar extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $hidden = (bool) $data['attachmentsHidden'];
        $current = $data['currentPin'];

        return [
            // A file is named in the bar; a recording only by its kind, its file name means nothing.
            'currentPinLabel' => $current instanceof Message ? $this->label($current, $hidden, named: true) : '',
            'pinLabels' => $data['pinnedMessages']
                ->mapWithKeys(fn (Message $message) => [$message->getKey() => $this->label($message, $hidden)])->all(),
        ];
    }

    private function label(Message $message, bool $hidden, bool $named = false): string
    {
        if (filled($message->body)) {
            return (string) $message->body;
        }

        $attachment = $message->attachment;
        $recording = $attachment?->isVoiceMessage() || $attachment?->isVideoMessage();

        return $named && ! $hidden && ! $recording && filled($attachment?->original_name)
            ? (string) $attachment->original_name
            : Attachment::previewLabel($attachment, $hidden);
    }
}
