<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

final readonly class Conversations
{
    /** @param array<int,User> $users */
    public function __construct(private Manifest $m, private SocialGraph $graph, private array $users, private MediaLibrary $library) {}

    /** Compact IDs are sufficient for later phases. No retained Eloquent graph. */
    public function seed(): array
    {
        $media = new Attachments($this->m, $this->library);
        $groups = new GroupHistory($this->m, $this->users, $media);
        $chats = [];
        foreach ($this->graph->groups as $n => $group) {
            $chats["group/{$n}"] = $this->m->checkpoint("group/{$n}", fn () => $groups->create($n, $group));
        }
        foreach (array_chunk($this->graph->pairs, 20, true) as $page => $pairs) {
            $chats += $this->m->checkpoint("pairs/{$page}", function () use ($pairs, $media): array {
                $results = [];
                foreach ($pairs as $i => $pair) {
                    $results["private/{$i}"] = $this->direct($pair, "private/{$i}", $media);
                }

                return $results;
            });
        }
        foreach (array_chunk(range(1, $this->m->spec->saved), 20) as $page => $people) {
            $chats += $this->m->checkpoint("saved/{$page}", function () use ($people): array {
                $results = [];
                foreach ($people as $id) {
                    $key = "self/{$id}";
                    Carbon::setTestNow($this->opening($key));
                    $user = $this->users[$id];
                    // Stored history: the application's panels offer no chat with oneself.
                    $chat = Wirechat::conversationModel();
                    $chat->type = ConversationType::SELF;
                    $chat->save();
                    $chat->participants()->create([
                        'participantable_type' => $user->getMorphClass(),
                        'participantable_id' => $user->getKey(),
                        'role' => ParticipantRole::OWNER,
                    ]);
                    $results[$key] = $this->remember($chat, $key, [$id], $this->graph->directory->topics($id)[0]);
                }

                return $results;
            });
        }
        foreach (array_chunk($this->graph->requests, 10, true) as $page => $requests) {
            $this->m->checkpoint("requests/{$page}", function () use ($requests, $media): void {
                foreach ($requests as $i => $request) {
                    $this->direct($request, "request/{$i}", $media, $i);
                }
            });
        }

        return $chats;
    }

    private function opening(string $key): CarbonImmutable
    {
        $s = $this->m->spec;

        return $s->reference->subDays($s->days + 1)->subMinutes($s->number("opened:{$key}", 900));
    }

    private function requireNew(?Conversation $chat, string $key): void
    {
        Dataset::ensure($chat?->wasRecentlyCreated === true, "Cannot adopt a previously created conversation at {$key}.");
    }

    private function remember(Conversation $chat, string $key, array $members, int $topic): array
    {
        $this->m->own('conversation', $key, $chat);
        $slots = [];
        $participants = $chat->participants()->get()->keyBy('participantable_id');
        Dataset::ensure($participants->count() === count($members), "Unexpected membership in {$key}.");
        foreach ($members as $id) {
            $member = $participants[$this->users[$id]->getKey()];
            Dataset::ensure($member->participantable_type === $this->users[$id]->getMorphClass(), "Unexpected participant type in {$key}.");
            $slots[$id] = $member->id;
            $this->m->own('participant', "{$key}/{$id}", $member);
        }

        return ['id' => $chat->getKey(), 'topic' => $topic, 'members' => $slots];
    }

    private function direct(array $pair, string $key, Attachments $media, ?int $requestIndex = null): array
    {
        ['a' => $a, 'b' => $b, 'topic' => $topic] = $pair;
        $sender = $this->users[$a];
        $recipient = $this->users[$b];
        $s = $this->m->spec;
        $at = $requestIndex === null ? $this->opening($key) : $s->reference->subMinutes(24 + $s->number("request:{$key}", min($s->days * 1400, 10080)));
        Carbon::setTestNow($at);
        $accepted = $pair['accepted'] ?? false;
        if ($requestIndex === null && ! $accepted) {
            $chat = $sender->createConversationWith($recipient);
            $this->requireNew($chat, $key);

            return $this->remember($chat, $key, [$a, $b], $topic);
        }

        $chat = $sender->sendMessageRequestTo($recipient);
        $this->requireNew($chat, $key);
        $request = $chat->pendingMessageRequestFor($recipient);
        $dismissed = $pair['dismissed'] ?? false;
        $limit = $chat->pendingMessageLimit(Wirechat::getPanel('chats'));
        $count = $dismissed || $accepted ? 1 : min($limit, 1 + $requestIndex % 3);
        Dataset::ensure($count > 0 && $request?->reservePendingMessages($count, $limit), "Request limit exceeded in {$key}.");
        $participant = $chat->participant($sender);
        $language = $this->graph->language($key, [$a, $b]) ?? $s->locale("{$key}/0");
        [$lines, $answer] = Correspondence::introduction($s, $key, $language, $topic);
        for ($i = 0; $i < $count; $i++) {
            Carbon::setTestNow($at->addSeconds(13 + 36 * $i));
            $photo = $i === 1 && $s->media && $requestIndex % 2 === 0;
            $message = $chat->messages()->create([
                'participant_id' => $participant->id,
                'body' => $photo ? null : $lines[$i],
                'type' => $photo ? MessageType::ATTACHMENT : MessageType::TEXT,
            ]);
            if (! $dismissed) {
                $fixture = "{$key}/introduction/{$i}";
                $this->m->own('message', $fixture, $message, $language);
                if ($photo) {
                    $media->deliver($message, $fixture, $topic, '1.jpg');
                }
            }
        }
        $chat->touch();
        Carbon::setTestNow($at->addMinutes(10));
        if ($dismissed) {
            $review = $chat->dismissMessageRequestFor($recipient, $recipient);
            Dataset::ensure($review !== null && $review->conversation_id === null, "Dismissal failed in {$key}.");
            $this->m->own('message_request', $key, $review);

            return [];
        }
        if ($accepted) {
            $chat->acceptMessageRequestFor($recipient, $recipient);
            Dataset::ensure(! $chat->hasActiveMessageRequest(), "Request still pending after acceptance in {$key}.");

            $state = $this->remember($chat, $key, [$a, $b], $topic);
            Carbon::setTestNow($at->addMinutes(11)->addSeconds($s->number("answer:{$key}", 190)));
            $response = $chat->messages()->create([
                'participant_id' => $state['members'][$b],
                'body' => $answer,
                'type' => MessageType::TEXT,
            ]);
            $this->m->own('message', "{$key}/introduction/1", $response, $language);

            return $state + ['accepted' => true];
        }

        $this->m->own('message_request', $key, $request);

        return $this->remember($chat, $key, [$a], $topic);
    }
}
