<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

/** The emoji picker's words and data, for a window that offers one. */
trait OffersEmojiCatalog
{
    /** @return array<string, mixed> What the emoji catalogue shows its categories and search in. */
    protected function pickerData(): array
    {
        $labels = __('wirechat::chat.emoji_picker');
        $russian = app()->getLocale() === 'ru';

        return [
            'emojiPickerI18n' => is_array($labels) ? $labels : __('wirechat::chat.emoji_picker', locale: 'en'),
            // Russian words find emoji in Russian; other languages search the English ones.
            'emojiData' => $russian ? 'data-ru.json' : 'data.json',
            'emojiLocale' => $russian ? 'ru' : null,
        ];
    }
}
