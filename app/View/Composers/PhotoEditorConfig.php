<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;

/**
 * livewire.chat.partials.photo-editor.
 */
class PhotoEditorConfig extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $chat = $this->renderedBy($component, Chat::class);

        return [
            'editor' => [
                'canTag' => $chat->conversation->isGroup() || $chat->conversation->isPrivate(),
                // Shortcuts beside the full picker follow the panel's reaction order.
                'stickers' => array_slice(array_values(array_unique($chat->panel()->getReactionEmojis())), 0, 6),
                'failed' => __('wirechat::media.editor.failed'),
                'tooLarge' => __('wirechat::media.editor.too_large'),
            ],
        ];
    }
}
