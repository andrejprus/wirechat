<?php

namespace App\Services\Account;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Support\AttachmentMeta;
use Wirechat\Wirechat\Support\MediaOptimizer;

/** Persist a local fixture inside the caller's transaction, without live delivery. */
final class DemoHistoryWriter
{
    public const string SOURCE = __DIR__.'/../../../database/seeders/history/';

    public function conversation(string $key, CarbonImmutable $start, CarbonImmutable $end, bool $waiting = false): Conversation
    {
        $conversation = Wirechat::conversationModel()->forceFill([
            'type' => $key === 'private' ? ConversationType::PRIVATE : ConversationType::GROUP,
            'meta' => ['demo_history' => $key] + ($waiting ? ['demo_history_waiting' => true] : []),
            'created_at' => $start,
            'updated_at' => $end,
        ]);
        // Keep the model's UUID generation active.
        $conversation->save();

        return $conversation;
    }

    public function group(Conversation $conversation, string $key, array $topic): void
    {
        $group = $conversation->group()->make([
            'name' => $topic['name'],
            'description' => $topic['description'],
        ])->forceFill(['created_at' => $conversation->created_at, 'updated_at' => $conversation->updated_at]);
        $group->saveQuietly();
        $this->attach($group, $key.'-cover.jpg');
    }

    public function member(Conversation $conversation, User $user, bool $owner): Participant
    {
        $participant = $conversation->participants()->make([
            'participantable_type' => $user->getMorphClass(),
            'participantable_id' => $user->getKey(),
            'role' => $owner ? ParticipantRole::OWNER : ParticipantRole::PARTICIPANT,
            'conversation_read_at' => $conversation->updated_at,
        ])->forceFill(['created_at' => $conversation->created_at, 'updated_at' => $conversation->updated_at]);
        $participant->saveQuietly();

        return $participant;
    }

    /**
     * @param  list<Participant>  $speakers
     * @param  list<array{0: int, 1: string, file?: string|array{string, string}, reply?: int}>  $lines
     */
    public function chapter(array $speakers, array $lines, CarbonImmutable $start): void
    {
        $messages = [];
        foreach ($lines as $index => $line) {
            $speaker = $speakers[$line[0] % count($speakers)];
            $time = $start->addMinutes($index * 3);
            $reply = isset($line['reply']) ? $messages[$line['reply']] : null;
            $messages[] = $this->message($speaker, $time, $line[1], $reply);

            // Wirechat sends an upload and its accompanying text as separate rows.
            if (isset($line['file'])) {
                $upload = $this->message($speaker, $time->addSeconds(8), null);
                $this->attach($upload, $line['file']);
            }
        }
    }

    private function message(Participant $speaker, CarbonImmutable $time, ?string $body, ?Message $reply = null): Message
    {
        $message = Wirechat::messageModel()->forceFill([
            'conversation_id' => $speaker->conversation_id,
            'participant_id' => $speaker->getKey(),
            'reply_id' => $reply?->getKey(),
            'type' => $body === null ? MessageType::ATTACHMENT : MessageType::TEXT,
            'body' => $body,
            'meta' => ['demo_history' => true],
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        // saving() classifies the body and applies the configured encryption.
        if (! $message->save()) {
            throw new RuntimeException('Unable to save a sample message.');
        }

        return $message;
    }

    /** @param string|array{string, string} $file Bundled JPEG or a named plain-text note. */
    private function attach(Message|Group $parent, string|array $file): void
    {
        if (is_string($file)) {
            $name = $file;
            $mime = 'image/jpeg';
            $source = self::SOURCE.$name;
            $bytes = file_get_contents($source);
            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('Missing sample photograph.');
            }
            $quality = MediaOptimizer::cleaningQuality();

            if ($quality !== null) {
                $image = MediaOptimizer::clean($bytes, null, $quality) ?? throw new RuntimeException('Unreadable sample photograph.');
                [$bytes, $mime] = [$image['bytes'], $image['mime']];
                $name = pathinfo($name, PATHINFO_FILENAME).'.'.$image['extension'];
            }

            $meta = AttachmentMeta::fromBytes($bytes, $mime)->toArray();
        } else {
            [$name, $bytes] = $file;
            $mime = 'text/plain';
            $title = ucfirst(str_replace('-', ' ', pathinfo($name, PATHINFO_FILENAME)));
            $bytes = $title."\n\n".$bytes."\n";
            $meta = ['size' => strlen($bytes)];
        }

        $storage = Wirechat::storage();
        $disk = Storage::disk($parent instanceof Group ? $storage->groupPhotoDisk() : $storage->messageDisk());
        $filename = Str::random(40).'.'.pathinfo($name, PATHINFO_EXTENSION);
        $path = trim($storage->attachmentsDirectory().'/demo-history/'.$filename, '/');
        $parent->getConnection()->afterRollBack(static fn () => $disk->delete($path));
        if (! $disk->put($path, $bytes)) {
            throw new RuntimeException('Unable to store a sample attachment.');
        }

        $relation = $parent instanceof Group ? $parent->cover() : $parent->attachment();
        $attachment = $relation->make([
            'file_path' => $path,
            'file_name' => $filename,
            'original_name' => $name,
            'mime_type' => $mime,
            'url' => $disk->url($path),
            'meta' => $meta,
        ])->forceFill(['created_at' => $parent->created_at, 'updated_at' => $parent->created_at]);
        $attachment->saveQuietly();
    }
}
