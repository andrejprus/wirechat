<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\MorphPairs;
use Wirechat\Wirechat\Support\Mute;

/**
 * The chats behind the owner's lists, and what can be done with all of a list's at once.
 *
 * @phpstan-type ListChat array{chat: Conversation, mine: Participant, peer: string|null, unread: int, muted: bool, archived: bool}
 */
class ListChats
{
    /**
     * The owner's chats that the chat list can show, keyed by conversation id.
     * Read once for all the lists, however many there are.
     *
     * @return Collection<int|string, ListChat>
     */
    public function of(Model $owner, Panel $panel): Collection
    {
        $query = Wirechat::conversationModel()->newQuery()
            ->whereHasParticipant($owner->getKey(), $owner->getMorphClass())
            ->withoutClosedSelfChats()->listable()->withoutDeleted()->withoutBlanksExceptNewGroups()->with('group');

        if ($panel->hasUnreadIndicator()) {
            $query->withUnreadCountFor($owner);
        }

        $chats = $panel->applyConversationsQueryModifier($query, $owner)->get()->keyBy('id');

        // The owner's side of every chat and both sides of the private ones, in one query.
        $sides = Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->whereIn('conversation_id', $chats->keys())
            ->where(fn (Builder $side) => $side->whereIn('conversation_id', $chats->filter(fn (Model $chat): bool => $chat instanceof Conversation && $chat->isPrivate())->keys())
                ->orWhere(fn (Builder $mine) => MorphPairs::one($mine, $owner, 'participantable')))
            ->get()->groupBy('conversation_id');

        $entries = collect();

        foreach ($chats as $id => $chat) {
            [$mine, $others] = $sides->get($id, collect())->partition(fn (Participant $side): bool => $side->participantable_type === $owner->getMorphClass()
                && (string) $side->participantable_id === (string) $owner->getKey());
            $mine = $mine->first();
            $peer = $others->first();

            if ($mine === null) {
                continue;
            }

            $entries->put($id, [
                'chat' => $chat,
                'mine' => $mine,
                'peer' => $peer === null || ! ($chat instanceof Conversation && $chat->isPrivate()) ? null : self::key($peer->participantable_type, $peer->participantable_id),
                // A chat marked unread counts as one.
                'unread' => max((int) $chat->getAttribute('unread_messages_count'), $mine->marked_unread_at === null ? 0 : 1),
                'muted' => Mute::active($mine->muted_until),
                'archived' => $mine->archived_at !== null,
            ]);
        }

        return $entries;
    }

    public static function key(string $type, mixed $id): string
    {
        return $type.'|'.$id;
    }

    /**
     * What these lists hold among the chats, each chat once.
     *
     * @param  Collection<int, ContactList>  $lists  with their members and chats loaded
     * @param  Collection<int|string, ListChat>  $chats  as of() gives them
     * @return Collection<int|string, ListChat>
     */
    public function in(Collection $lists, Collection $chats): Collection
    {
        $people = $lists->flatMap->members->mapWithKeys(fn ($member): array => [self::key($member->peer_type, $member->peer_id) => true]);
        $alone = $lists->flatMap->chats->pluck('conversation_id', 'conversation_id');

        return $chats->filter(fn (array $chat, int|string $id): bool => $alone->has($id) || $people->has((string) $chat['peer']));
    }

    /** Marks as read what is unread. Receipts follow, as when each chat is opened. */
    public function markRead(Model $owner, Panel $panel, ContactList $list): void
    {
        $locks = app(ChatLocks::class);
        $this->each($owner, $panel, $list, function (array $chat) use ($owner, $locks): void {
            // A chat behind its PIN stays unread: reading it would tell the sender.
            if ($chat['unread'] > 0 && ! $locks->isClosed($chat['chat']->getKey(), $owner)) {
                $chat['chat']->markAsRead($owner);
            }
        });
    }

    /** Null turns the notifications on again. A request that waits for an answer is left alone. */
    public function mute(Model $owner, Panel $panel, ContactList $list, ?string $duration): void
    {
        $this->each($owner, $panel, $list, function (array $chat) use ($duration): void {
            if (($duration !== null || $chat['muted']) && ! $chat['chat']->isSelf() && ! $chat['chat']->hasActiveMessageRequest()) {
                Mute::set($chat['mine'], $duration);
            }
        });
    }

    public function archive(Model $owner, Panel $panel, ContactList $list, bool $archived): void
    {
        $archive = app(ChatArchive::class);
        $this->each($owner, $panel, $list, fn (array $chat) => $archive->set($chat['mine'], $archived));
    }

    private function each(Model $owner, Panel $panel, ContactList $list, callable $act): void
    {
        $lists = app(ContactLists::class);
        $all = $lists->of($owner);
        $inside = $all->whereIn('id', $lists->subtree($all, $list->getKey()))->load('members', 'chats');

        foreach ($this->in($inside, $this->of($owner, $panel)) as $chat) {
            if (Access::conversation($owner, 'viewChat', $chat['chat'])) {
                $act($chat);
            }
        }
    }
}
