<?php

namespace Wirechat\Wirechat\View\Composers;

use Livewire\Component;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Panel;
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
        $conversation = $component->conversation;
        $admin = ($data['authParticipant'] ?? null)?->isAdmin() ?? false;

        // The key itself comes back where neither the locale nor the fallback is shipped.
        $emojiPickerI18n = __('wirechat::chat.emoji_picker');

        return [
            'hasEmojiPicker' => $panel->hasEmojiPicker(),
            'floatingEmojiPicker' => $panel->emojiPickerPosition() === EmojiPickerPosition::Floating,
            'emojiPickerI18n' => is_array($emojiPickerI18n) ? $emojiPickerI18n : __('wirechat::chat.emoji_picker', locale: 'en'),
            'authIsAdmin' => $admin,
            'uploadOptions' => $this->uploadOptions($panel),
            'canCompose' => ! $component->canRespondToMessageRequest
                && (! $conversation->isGroup() || $admin || $conversation->group?->allowsMembersToSendMessages())
                && (! $conversation->isPrivate() || $component->canSendMessage()),
        ];
    }

    private function uploadOptions(Panel $panel): array
    {
        $maxUploads = $panel->getMaxUploads();
        $options = [
            'maxUploads' => $maxUploads,
            'batchSize' => FileUploadConfiguration::isUsingS3() ? 1 : (int) ini_get('max_file_uploads'),
            'maxPostBytes' => ini_parse_quantity((string) ini_get('post_max_size')),
            'failed' => __('wirechat::chat.labels.upload_failed'),
        ];

        foreach (['media', 'files'] as $field) {
            $max = $field === 'media' ? $panel->getMediaMaxUploadSize() : $panel->getFileMaxUploadSize();
            $extensions = $field === 'media' ? $panel->getMediaMimes() : $panel->getFileMimes();
            $label = __("wirechat::chat.inputs.{$field}.label");
            $options[$field] = [
                'maxBytes' => $max * 1024,
                'extensions' => array_map('strtolower', array_values($extensions ?? [])),
                'tooMany' => __('wirechat::validation.max.array', ['attribute' => $label, 'max' => $maxUploads]),
                'tooLarge' => __('wirechat::validation.max.file', ['attribute' => $label, 'max' => $max]),
                'invalidType' => __('wirechat::validation.mimes', ['attribute' => $label, 'values' => implode(', ', $extensions ?? [])]),
            ];
        }

        return $options;
    }
}
