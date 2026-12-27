<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\AttachmentMeta;

/** A request can change recipients without changing the list's badge count. */
final class RecordingPreviews
{
    /**
     * Read the visible labels for the retained rows and new page together.
     *
     * @param  iterable<Conversation>  $conversations
     * @return array<int|string, string> labels keyed by conversation
     */
    public static function labels(iterable $conversations, Model|Authenticatable|null $viewer, Panel $panel): array
    {
        if (! $viewer) {
            return [];
        }

        $groups = [];
        foreach ($conversations as $chat) {
            $message = $chat->lastMessage;
            if ($message?->isAttachment() && blank($message->body)) {
                // A host can put the same message key on two connections.
                $connection = (string) $message->getConnectionName();
                $groups[$connection]['messages'][] = $message;
                $groups[$connection]['chats'][$message->getKey()] = $chat;
            }
        }

        $labels = [];
        foreach ($groups as ['messages' => $messages, 'chats' => $chats]) {
            $names = self::names(new Collection($messages));
            if ($names === []) {
                continue;
            }

            $recorded = new Collection(array_intersect_key($chats, $names));
            $hidden = array_flip(Conversation::hiddenAttachmentPreviewIds($recorded, $viewer, $panel));
            foreach ($recorded as $messageId => $chat) {
                if (! isset($hidden[$chat->getKey()])) {
                    $labels[$chat->getKey()] = $names[$messageId];
                }
            }
        }

        return $labels;
    }

    /**
     * A label needs only the recording marker. Preserve preloaded relationships
     * and host model scopes, casts and recording accessors.
     *
     * @param  Collection<int, Message>  $messages
     * @return array<int|string, string>
     */
    private static function names(Collection $messages): array
    {
        $names = [];
        if (Wirechat::attachmentModelClass() !== Attachment::class
            || $messages->contains(fn (Message $message) => $message::class !== Message::class || $message->relationLoaded('attachment'))) {
            $messages->loadMissing('attachment');
            foreach ($messages as $message) {
                $file = $message->attachment;
                if ($file?->isVoiceMessage() || $file?->isVideoMessage()) {
                    $names[$message->getKey()] = Attachment::previewLabel($file);
                }
            }

            return $names;
        }

        // Match morphOne before checking the type. Decoding the two-column
        // result also tolerates invalid legacy JSON like the model's array cast.
        $files = Attachment::on($messages->first()->getConnectionName())->whereMorphedTo('attachable', $messages)
            ->orderBy('id')->toBase()->get(['attachable_id', 'meta'])->unique('attachable_id');
        foreach ($files as $file) {
            $data = Json::decode((string) $file->meta);
            $kind = is_array($data) ? AttachmentMeta::fromArray($data)->recording() : null;
            if ($kind !== null) {
                $names[$file->attachable_id] = __($kind === 'voice'
                    ? 'wirechat::chat.recording.voice_message'
                    : 'wirechat::chat.recording.video_message');
            }
        }

        return $names;
    }
}
