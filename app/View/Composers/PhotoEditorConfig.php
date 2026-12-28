<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/**
 * livewire.chat.partials.photo-editor.
 */
class PhotoEditorConfig extends Composer
{
    private const array STICKERS = ['😀', '😂', '😍', '😎', '🥳', '😮', '😢', '👍', '👏', '🔥', '🎉', '❤️'];

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return [
            'editor' => [
                'canTag' => $chat->conversation->isGroup() || $chat->conversation->isPrivate(),
                // The panel's first reactions, then a few more: two rows, not the whole picker.
                'stickers' => array_slice(array_values(array_unique([...array_slice($chat->panel()->getReactionEmojis(), 0, 6), ...self::STICKERS])), 0, 16),
                'failed' => __('wirechat::media.editor.failed'),
                'tooLarge' => __('wirechat::media.editor.too_large'),
            ],
        ];
    }
}
