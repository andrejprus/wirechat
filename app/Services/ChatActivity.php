<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Wirechat\Wirechat\Enums\ChatAction;
use Wirechat\Wirechat\Events\TypingChanged;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;

/**
 * Tells the other members what somebody is doing in a chat right now: by an event
 * where the panel broadcasts, and by a few seconds in the cache for the pages that
 * ask because no live connection tells them. Nothing is written to the database
 * and nothing is logged.
 */
class ChatActivity
{
    /** Pusher and Reverb take this many channels in one publish. */
    private const CHANNELS_PER_EVENT = 100;

    /** What is not said again is over after this many seconds. */
    private const SECONDS = 6;

    public function __construct(private readonly Presence $presence) {}

    /**
     * False when the user may not write to the conversation: then nothing is sent.
     */
    public function signal(Model|Authenticatable $user, Conversation $conversation, ChatAction $action): bool
    {
        $participant = $conversation->participant($user);

        if (! $participant instanceof Participant || $conversation->isSelfConversation() || ! Access::viewChat($user, $conversation)) {
            return false;
        }

        $others = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversation->getKey())
            ->whereKeyNot($participant->getKey());

        if ($conversation->isPrivate()) {
            // A private peer who deleted the chat is still its peer.
            $others = Wirechat::participantModelClass()::withoutGlobalScopes()
                ->where('conversation_id', $conversation->getKey())
                ->whereKeyNot($participant->getKey());
        }

        $people = $others->with('participantable')->get()->pluck('participantable')->filter()->values();
        $receiver = $conversation->isPrivate() ? $people->first() : null;

        if (! $this->mayWrite($user, $conversation, $participant, $receiver)) {
            return false;
        }

        $panel = Wirechat::currentPanel();
        if (! $panel?->hasPresence()) {
            return true;
        }

        // The member shows nobody what they are doing. Allowed, but not sent.
        if (! Wirechat::settings($user)->typing_indicator_enabled) {
            return true;
        }

        // Unlike an account-wide presence refresh, a typing hint names a writer and a chat.
        $channels = $people
            ->reject(fn (Model $person): bool => $this->presence->blocks($person, $user))
            ->map(fn (Model $person): string => $this->presence->channel($panel, $person))
            ->values()->all();

        $actor = hash('xxh128', $user->getMorphClass().'|'.$user->getKey());
        $name = (string) ($user->wirechat_name ?? '');
        $at = (int) now()->getTimestampMs();

        // Before the event, as publishing one can take seconds to fail.
        $this->keep($this->key($panel, $conversation->getKey()), $actor, $action === ChatAction::CANCEL
            ? null : ['name' => $name, 'action' => $action->value, 'at' => $at, 'to' => $channels]);

        if (! $panel->hasBroadcasting()) {
            return true;
        }

        foreach (array_chunk($channels, self::CHANNELS_PER_EVENT) as $chunk) {
            broadcast(new TypingChanged($chunk, $conversation->getKey(), $actor, $name, $action, $at));
        }

        return true;
    }

    /**
     * What the others are doing in these chats, for a page that asks: only what was
     * meant for this viewer when it was said, and only of chats they may see now.
     *
     * @param  list<string>  $conversationIds  As the browser names them.
     * @return array<string, list<array{actor: string, name: string, action: string, at: int}>>
     */
    public function current(Panel $panel, Model $viewer, array $conversationIds): array
    {
        if ($conversationIds === []) {
            return [];
        }

        $keys = [];
        foreach ($conversationIds as $id) {
            $keys[$this->key($panel, $id)] = $id;
        }

        $channel = $this->presence->channel($panel, $viewer);
        $current = [];

        foreach ($this->cache()->many(array_keys($keys)) as $key => $stored) {
            $hints = [];
            foreach ($this->fresh($stored) as $actor => $hint) {
                if (in_array($channel, $hint['to'], true)) {
                    $hints[] = ['actor' => (string) $actor, 'name' => $hint['name'], 'action' => $hint['action'], 'at' => $hint['at']];
                }
            }

            // Looked up only while somebody is at it.
            if ($hints !== [] && $this->shows($viewer, $keys[$key])) {
                $current[$keys[$key]] = $hints;
            }
        }

        return $current;
    }

    private function shows(Model $viewer, string $conversationId): bool
    {
        $conversation = Wirechat::conversationModelClass()::find($conversationId);

        return $conversation instanceof Conversation
            && Access::viewChat($viewer, $conversation)
            && ! app(ChatLocks::class)->isClosed($conversation->getKey(), $viewer);
    }

    /** @param  array{name: string, action: string, at: int, to: list<string>}|null  $hint  null forgets the actor */
    private function keep(string $key, string $actor, ?array $hint): void
    {
        $cache = $this->cache();
        $write = function () use ($cache, $key, $actor, $hint): void {
            $hints = $this->fresh($cache->get($key));
            unset($hints[$actor]);

            if ($hint !== null) {
                $hints[$actor] = $hint;
            }

            $hints === [] ? $cache->forget($key) : $cache->put($key, $hints, self::SECONDS + 1);
        };
        $store = $cache->getStore();

        try {
            // Two people of a group type at once.
            $store instanceof LockProvider ? $store->lock($key.':lock', 3)->block(1, $write) : $write();
        } catch (LockTimeoutException) {
            // It is said again in a moment.
        }
    }

    /** @return array<string, array{name: string, action: string, at: int, to: list<string>}> */
    private function fresh(mixed $stored): array
    {
        $since = now()->getTimestampMs() - self::SECONDS * 1000;

        return is_array($stored) ? array_filter($stored, static fn (array $hint): bool => $hint['at'] > $since) : [];
    }

    private function key(Panel $panel, int|string $conversationId): string
    {
        return "wirechat:typing:{$panel->getId()}:{$conversationId}";
    }

    /** Never a table: this is written every few seconds while somebody types. */
    private function cache(): Repository
    {
        $name = config()->string('cache.default');
        $stores = config("cache.stores.{$name}.driver") === 'failover' ? config()->array("cache.stores.{$name}.stores") : [$name];
        $database = array_any($stores, static fn (mixed $store): bool => config("cache.stores.{$store}.driver") === 'database');

        return Cache::store($database ? 'file' : $name);
    }

    private function mayWrite(Model|Authenticatable $user, Conversation $conversation, Participant $participant, ?Model $receiver): bool
    {
        return Access::post($user, $conversation, $participant, $receiver);
    }
}
