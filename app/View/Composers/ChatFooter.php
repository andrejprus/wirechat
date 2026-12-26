<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Support\Enums\EmojiPickerPosition;

/**
 * livewire.chat.partials.footer.
 */
class ChatFooter extends Composer
{
    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $panel = $component->panel();

        return [
            'hasEmojiPicker' => $panel->hasEmojiPicker(),
            'floatingEmojiPicker' => $panel->emojiPickerPosition() === EmojiPickerPosition::Floating,
            'emojiPickerI18n' => __('wirechat::chat.emoji_picker'),
            'authIsAdmin' => ($data['authParticipant'] ?? null)?->isAdmin() ?? false,
        ];
    }
}
