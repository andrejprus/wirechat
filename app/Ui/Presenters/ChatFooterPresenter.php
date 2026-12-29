<?php

namespace Wirechat\Wirechat\Ui\Presenters;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Services\SecretChats;
use Wirechat\Wirechat\Support\Enums\EmojiPickerPosition;
use Wirechat\Wirechat\Support\VideoMetadata;

/**
 * What the foot of an open chat shows: the composer and what it may take, or why
 * nothing can be written there. The caller has already checked that the viewer may
 * see the chat.
 *
 * `footerNotice` is 'request' (the viewer answers a message request), 'admins' (only
 * the admins of this group write), 'self' (a chat with oneself that takes nothing),
 * 'unavailable' (nothing can be written), 'pending' (the viewer's request waits) or
 * null.
 */
class ChatFooterPresenter
{
    /**
     * Where the open chat stands with message requests: the viewer is asked to
     * accept one, or waits for their own to be answered.
     *
     * @return array{respond: bool, pending: bool}
     */
    public function requestState(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Model $participant,
        ?Model $receiverParticipant,
    ): array {
        if (! $panel->hasMessageRequests() || ! $conversation->isPrivate()) {
            return ['respond' => false, 'pending' => false];
        }

        return [
            'respond' => ! $participant && $conversation->hasPendingMessageRequestFor($viewer),
            'pending' => (bool) $participant && $receiverParticipant === null
                && $conversation->hasPendingMessageRequestFrom($viewer),
        ];
    }

    /**
     * @param  mixed  $receiver  the other person of a private chat, the viewer in a chat with oneself, null in a group
     * @param  Closure(): bool  $postingAllowed  asked only where no request is to be answered
     * @return array<string, mixed>
     */
    public function present(
        Panel $panel,
        Model|Authenticatable|null $viewer,
        Conversation $conversation,
        ?Participant $participant,
        mixed $receiver,
        bool $respondsToRequest,
        bool $awaitsAnswer,
        Closure $postingAllowed,
    ): array {
        $hasMediaUploads = $panel->hasMediaUploads();
        $admin = $participant?->isAdmin() ?? false;

        // The key itself comes back where neither the locale nor the fallback is shipped.
        $emojiPickerI18n = __('wirechat::chat.emoji_picker');

        // The counter's sentences, with the plural forms of the language.
        $splitLabels = [];
        for ($count = 2; $panel->hasMessageSplitting() && $count <= $panel->getMaxMessageParts(); $count++) {
            $splitLabels[$count] = trans_choice('wirechat::splitting.will_send', $count, ['count' => $count]);
        }

        $values = [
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
            'voiceRefused' => $recorder !== null && $this->voiceRefused($viewer, $conversation, $receiver),
            // A recording this server could not clean would be refused.
            'recordingUnavailable' => $recorder !== null && VideoMetadata::refusedExtensions() !== [],
            // A secret chat is written on its own page only.
            'canCompose' => ! $respondsToRequest && $postingAllowed()
                && ! app(SecretChats::class)->isSecret($conversation->getKey()),
            'selfReadOnly' => $conversation->isSelf() && ! $panel->hasSelfMessaging(),
        ];

        return $values + [
            'footerNotice' => match (true) {
                $respondsToRequest => 'request',
                ! $values['canCompose'] => match (true) {
                    $conversation->isGroup() => 'admins',
                    $values['selfReadOnly'] => 'self',
                    default => 'unavailable',
                },
                $awaitsAnswer => 'pending',
                default => null,
            },
            // Whether the others are told that the viewer is typing or recording.
            'reportsActivity' => $panel->hasPresence() && $panel->hasBroadcasting() && ! $conversation->isSelfConversation(),
        ];
    }

    /**
     * What the file inputs accept, without what this server would refuse. An empty
     * list closes the input, as accept="" would allow everything.
     *
     * @return array{mediaAccept: string, fileAccept: string}
     */
    public function accepts(Panel $panel): array
    {
        return [
            'mediaAccept' => $this->accept($panel->getMediaUploadMimes()),
            'fileAccept' => $this->accept($panel->getFileMimes()),
        ];
    }

    /**
     * What the photo editor offers.
     *
     * @return array{canTag: bool, stickers: list<string>, failed: string, tooLarge: string}
     */
    public function photoEditor(Panel $panel, Conversation $conversation): array
    {
        return [
            'canTag' => $conversation->isGroup() || $conversation->isPrivate(),
            // Shortcuts beside the full picker follow the panel's reaction order.
            'stickers' => array_slice(array_values(array_unique($panel->getReactionEmojis())), 0, 6),
            'failed' => (string) __('wirechat::media.editor.failed'),
            'tooLarge' => (string) __('wirechat::media.editor.too_large'),
        ];
    }

    /** @param  array<int|string, string>|null  $extensions */
    private function accept(?array $extensions): string
    {
        return collect(VideoMetadata::acceptedExtensions($extensions ?? []))->map(fn (string $extension): string => '.'.$extension)->implode(',');
    }

    /** The other person's privacy setting turns down voice and video messages. */
    private function voiceRefused(Model|Authenticatable|null $viewer, Conversation $conversation, mixed $receiver): bool
    {
        return $viewer instanceof Model && $receiver instanceof Model && $conversation->isPrivate()
            && ! app(Privacy::class)->allows($receiver, $viewer, PrivacySetting::VOICE_MESSAGES);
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
