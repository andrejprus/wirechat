<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Throwable;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;
use Wirechat\Wirechat\Support\MessageDelivery;

/**
 * Service messages about members. A message belongs to the member it is about
 * and keeps only what happened and who did it, so that it is worded in the
 * language of whoever reads it.
 */
class MembershipMessages
{
    /** Events that name who did it. */
    private const array WITH_ACTOR = ['added', 'approved', 'owner'];

    /** @var array<string, Participant|null> */
    private array $actors = [];

    /** A conversation belongs to no panel, so an administrator's page or a job writes them too. */
    private function panel(): ?Panel
    {
        $registry = app(PanelRegistry::class);

        foreach ([$registry->getCurrent(), ...array_values($registry->all())] as $panel) {
            if ($panel?->hasMembershipMessages()) {
                return $panel;
            }
        }

        return null;
    }

    public function enabled(): bool
    {
        return $this->panel() !== null;
    }

    /**
     * Write the line inside the caller's transaction and publish it once that
     * transaction has committed.
     *
     * @param  "added"|"approved"|"link"|"rejoined"|"joined"|"owner"  $event
     */
    public function record(Conversation $conversation, Participant $member, string $event, ?Participant $by = null): void
    {
        $panel = $this->panel();

        // An encrypted group stores nothing readable, and a line about a member is not encrypted.
        if ($panel === null || ! $conversation->isGroup() || app(SecretChats::class)->isSecret($conversation->getKey())) {
            return;
        }

        $message = Wirechat::messageModelClass()::create([
            'conversation_id' => $conversation->getKey(),
            'participant_id' => $member->getKey(),
            'meta' => ['service' => ['event' => $event, 'by' => $by?->getKey()]],
        ]);

        $conversation->touch();

        if (! $panel->hasBroadcasting()) {
            return;
        }

        // Also to the sender's own connection: the chat that added somebody shows the line too.
        MessageDelivery::afterCommit($message, static function () use ($conversation, $message, $panel): void {
            try {
                broadcast(new MessageCreated($message, $panel->getId()));
                NotifyParticipants::dispatch($conversation, $message, $panel->getId());
            } catch (Throwable $failure) {
                MessageDelivery::reportFailure(MessageCreated::class, $failure);
            }
        });
    }

    /** The line as this reader sees it, or null when the message is not one. */
    public function describe(Message $message, Model|Authenticatable|null $reader): ?string
    {
        if (! $message->isMembershipMessage()) {
            return null;
        }

        $event = (string) $message->meta['service']['event'];
        $member = $message->sendable;
        $by = $this->actor($message);
        $isReader = static fn (mixed $account): bool => $account instanceof Model && $reader instanceof Model && $account->is($reader);
        $suffix = match (true) {
            in_array($event, self::WITH_ACTOR, true) && $by === null => $isReader($member) ? '_unknown_you' : '_unknown',
            $isReader($member) => '_you',
            in_array($event, self::WITH_ACTOR, true) && $isReader($by) => '_by_you',
            default => '',
        };

        return __('wirechat::membership.'.$event.$suffix, [
            'name' => $member->wirechat_name ?? __('wirechat::chat.labels.user'),
            'by' => $by->wirechat_name ?? '',
        ]);
    }

    private function actor(Message $message): ?Model
    {
        $id = $message->meta['service']['by'] ?? null;

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $key = $message->conversation_id.'|'.$id;

        if (! array_key_exists($key, $this->actors)) {
            $this->actors[$key] = Wirechat::participantModelClass()::query()
                ->withoutGlobalScopes()
                ->where('conversation_id', $message->conversation_id)
                ->whereKey($id)
                ->with('participantable')
                ->first();
        }

        return $this->actors[$key]?->participantable;
    }
}
