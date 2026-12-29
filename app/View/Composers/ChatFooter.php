<?php

namespace Wirechat\Wirechat\View\Composers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Enums\EmojiPickerPosition;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * livewire.chat.partials.footer.
 */
class ChatFooter extends Composer
{
    /** A custom header or message may also show the current reply or upload. */
    public static function canKeepWindow(): bool
    {
        return self::shippedViews(
            'livewire.chat.chat', 'livewire.chat.partials.header', 'livewire.chat.partials.body',
            'livewire.chat.partials.footer', 'livewire.chat.partials.footer-notice', 'livewire.chat.partials.draft-form',
            'livewire.chat.partials.edit-form', 'livewire.chat.partials.emoji-picker', 'livewire.chat.partials.emoji-catalog',
            'livewire.chat.partials.message', 'livewire.chat.partials.image',
            'livewire.chat.partials.file', 'livewire.chat.partials.group-invite',
            'livewire.chat.partials.previews', 'livewire.chat.partials.recorder', 'livewire.chat.partials.media-viewer',
            'livewire.presence', 'livewire.chat.partials.activity', 'livewire.chat.partials.status',
            'livewire.chat.partials.receiver-name', 'livewire.chat.partials.upload-edit', 'livewire.chat.partials.photo-editor',
            'livewire.chat.partials.photo-tags',
        );
    }

    /** The views that may show how far the history reaches must be the shipped ones too. */
    public static function canKeepHistory(): bool
    {
        return self::canKeepWindow() && self::shippedViews(
            'livewire.chat.partials.scroll-latest', 'livewire.chat.partials.first-unread', 'livewire.chat.partials.next-unread',
        );
    }

    /** A published search bar may show what changes; the shipped one never updates itself. */
    public static function canKeepSearchBar(): bool
    {
        return self::shippedViews('livewire.chat.partials.search-bar');
    }

    #[\Override]
    protected function data(array $data, ?Component $component): array
    {
        $component = $this->renderedBy($component, Chat::class);
        $panel = $component->panel();
        $hasMediaUploads = $panel->hasMediaUploads();
        $admin = ($data['authParticipant'] ?? null)?->isAdmin() ?? false;

        // The key itself comes back where neither the locale nor the fallback is shipped.
        $emojiPickerI18n = __('wirechat::chat.emoji_picker');

        // The counter's sentences, with the plural forms of the language.
        $splitLabels = [];
        for ($count = 2; $panel->hasMessageSplitting() && $count <= $panel->getMaxMessageParts(); $count++) {
            $splitLabels[$count] = trans_choice('wirechat::splitting.will_send', $count, ['count' => $count]);
        }

        return [
            'splitLabels' => json_encode($splitLabels, JSON_FORCE_OBJECT),
            'hasEmojiPicker' => $panel->hasEmojiPicker(),
            'hasMediaUploads' => $hasMediaUploads,
            // With one kind of attachment there is nothing to choose between.
            'hasSingleAttachmentKind' => $panel->hasFileAttachments() xor $hasMediaUploads,
            'floatingEmojiPicker' => $panel->emojiPickerPosition() === EmojiPickerPosition::Floating,
            'emojiPickerI18n' => is_array($emojiPickerI18n) ? $emojiPickerI18n : __('wirechat::chat.emoji_picker', locale: 'en'),
            'authIsAdmin' => $admin,
            'uploadOptions' => $this->uploadOptions($panel),
            'recorderOptions' => $recorder = $this->recorderOptions($panel),
            'voiceRefused' => $recorder !== null && $this->voiceRefused($component),
            // A recording this server could not clean would be refused.
            'recordingUnavailable' => $recorder !== null && VideoMetadata::refusedExtensions() !== [],
            // A secret chat is written on its own page only.
            'canCompose' => ! $component->canRespondToMessageRequest && $component->postingAllowed
                && ! app(SecretChats::class)->isSecret($component->conversation->getKey()),
            'selfReadOnly' => $component->conversation->isSelf() && ! $panel->hasSelfMessaging(),
        ];
    }

    /** The other person's privacy setting turns down voice and video messages. */
    private function voiceRefused(Chat $chat): bool
    {
        $viewer = auth()->user();

        return $viewer instanceof Model && $chat->receiver instanceof Model && $chat->conversation->isPrivate()
            && ! app(Privacy::class)->allows($chat->receiver, $viewer, PrivacySetting::VOICE_MESSAGES);
    }

    private function uploadOptions(Panel $panel): array
    {
        $maxUploads = $panel->getMaxUploads();
        $options = [
            'maxUploads' => $maxUploads,
            'batchSize' => FileUploadConfiguration::isUsingS3() ? 1 : (int) ini_get('max_file_uploads'),
            'maxPostBytes' => ini_parse_quantity((string) ini_get('post_max_size')),
            'failed' => __('wirechat::chat.labels.upload_failed'),
            'dropBusy' => __('wirechat::chat.drop.busy'),
            'dropUnavailable' => __('wirechat::chat.drop.unavailable'),
            'compression' => $this->compression($panel),
        ];

        foreach (['media', 'files'] as $field) {
            $max = $field === 'media' ? $panel->getMediaUploadMaxSize() : $panel->getFileMaxUploadSize();
            // Dropped and pasted files are checked against this list too.
            $extensions = VideoMetadata::acceptedExtensions(($field === 'media'
                ? $panel->getMediaUploadMimes()
                : ($panel->hasFileAttachments() ? $panel->getFileMimes() : [])) ?? []);
            $label = __("wirechat::chat.inputs.{$field}.label");
            $options[$field] = [
                'maxBytes' => $max * 1024,
                'extensions' => array_map('strtolower', $extensions),
                'tooMany' => __('wirechat::validation.max.array', ['attribute' => $label, 'max' => $maxUploads]),
                'tooLarge' => __('wirechat::validation.max.file', ['attribute' => $label, 'max' => $max]),
                'invalidType' => __('wirechat::validation.mimes', ['attribute' => $label, 'values' => implode(', ', $extensions)]),
            ];
        }

        return $options;
    }

    /**
     * Null when photos are uploaded as they are.
     *
     * @return array{side: int, quality: float}|null
     */
    private function compression(Panel $panel): ?array
    {
        $extensions = array_map('strtolower', $panel->getMediaUploadMimes());

        return $panel->hasPhotoCompression() && array_intersect($extensions, ['jpg', 'jpeg']) !== []
            ? ['side' => $panel->getPhotoMaxSide(), 'quality' => $panel->getPhotoQuality() / 100]
            : null;
    }

    /** Null when the panel records neither, so that the footer adds nothing. */
    private function recorderOptions(Panel $panel): ?array
    {
        if (! $panel->hasVoiceMessages() && ! $panel->hasVideoMessages()) {
            return null;
        }

        // The smallest of the panel's limit, Livewire's temporary upload rule and PHP's.
        $server = array_filter([
            ini_parse_quantity((string) ini_get('upload_max_filesize')),
            ini_parse_quantity((string) ini_get('post_max_size')),
        ]);
        foreach (FileUploadConfiguration::rules() as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'max:')) {
                $server[] = (int) substr($rule, 4) * 1024;
            }
        }
        $limit = fn (bool $enabled, int $seconds, int $kilobytes): ?array => $enabled
            ? ['maxSeconds' => $seconds, 'maxBytes' => min([$kilobytes * 1024, ...$server])]
            : null;
        $voice = $limit($panel->hasVoiceMessages(), $panel->getVoiceMessageMaxDuration(), $panel->getVoiceMessageMaxUploadSize());
        $video = $limit($panel->hasVideoMessages(), $panel->getVideoMessageMaxDuration(), $panel->getVideoMessageMaxUploadSize());

        $messages = [];
        foreach (['denied', 'no_device', 'unsupported', 'insecure', 'failed', 'camera', 'microphone'] as $key) {
            $messages[Str::camel($key)] = __("wirechat::chat.recording.{$key}");
        }
        $messages['tooLarge'] = __('wirechat::chat.recording.too_large', ['size' => (int) floor(($video ?? $voice)['maxBytes'] / 1048576)]);
        $messages['tooLong'] = __('wirechat::chat.recording.too_long', ['seconds' => ($video ?? $voice)['maxSeconds']]);

        return ['voice' => $voice, 'video' => $video, 'messages' => $messages];
    }
}
