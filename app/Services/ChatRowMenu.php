<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\WaitingReplyDelay;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

/**
 * What the menu of a listed chat offers one viewer. Nothing here writes: each
 * action finds the chat and asks for its entry again before it does anything.
 */
class ChatRowMenu
{
    /**
     * The chat whose menu a signed-in account that may use the panel asks about;
     * null where it is no chat of theirs.
     */
    public function chat(Panel $panel, ?Authenticatable $viewer, mixed $id): ?Conversation
    {
        abort_unless($viewer !== null, 401);
        abort_unless(Access::panel($viewer, $panel), 403);
        abort_unless($viewer instanceof Model, 401);

        return $this->find($viewer, $id);
    }

    /**
     * The chat of an entry that is asked for, refused where its menu does not offer
     * that entry: the id and the entry come from the browser.
     *
     * @param  Closure(Conversation): list<string>  $offered  what the menu of the chat offers
     */
    public function entry(?Conversation $chat, string $entry, Closure $offered): Conversation
    {
        abort_unless($chat !== null && in_array($entry, $offered($chat), true), 403);

        return $chat;
    }

    /** The chat of this id, when the viewer belongs to it and may view it. The id comes from the browser. */
    public function find(Model $viewer, mixed $id): ?Conversation
    {
        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $chat = Wirechat::conversationModelClass()::query()->find($id);

        return $chat && $viewer->belongsToConversation($chat) && Access::conversation($viewer, 'viewChat', $chat) ? $chat : null;
    }

    /**
     * @param  Closure(): Collection<int, ContactList>  $lists  the viewer's lists
     * @return list<string>
     */
    public function actions(Panel $panel, Model $viewer, Conversation $chat, Closure $lists): array
    {
        $own = Access::removableChat($chat);
        $participant = $chat->participant($viewer);
        // Nothing to mute in a chat with oneself or while a request waits.
        $member = $chat->isSelf() || ($chat->isPrivate() && $chat->hasActiveMessageRequest()) ? null : $participant;
        $muted = $member !== null && Mute::active($member->muted_until);
        $unread = $panel->hasUnreadIndicator()
            && ($participant?->marked_unread_at !== null
                // A user model may count in its own way.
                || (method_exists($viewer, 'getUnreadCount') ? $viewer->getUnreadCount($chat) : $chat->getUnreadCountFor($viewer)) > 0);
        $locks = app(ChatLocks::class);
        $locked = $locks->has($chat->getKey(), $viewer);
        // Nothing reads or destroys a chat behind a PIN that was not entered.
        $open = ! $locks->isClosed($chat->getKey(), $viewer);

        return array_keys(array_filter([
            'open' => true,
            'noreply' => $participant !== null && $this->waitsForReply($viewer, $chat),
            'read' => $open && $unread,
            'unread' => $panel->hasUnreadIndicator() && $participant !== null && ! $unread,
            'search' => $open && $panel->hasMessageSearch(),
            'info' => $open && ($chat->isGroup() || ! $chat->hasActiveMessageRequest()),
            'pin' => $participant !== null && ($locked || ($panel->hasChatLocks() && $locks->ready())),
            'lock' => $locked && $open,
            'mute' => $member !== null && ! $muted,
            'unmute' => $muted,
            // Only a group has mentions to say something about.
            'mentions' => $chat->isGroup() && $member !== null && ! $muted,
            'lists' => $participant !== null && $panel->hasContactLists() && $lists()->isNotEmpty(),
            'archive' => $participant !== null && $panel->hasChatArchive() && $participant->archived_at === null,
            'unarchive' => $participant !== null && $panel->hasChatArchive() && $participant->archived_at !== null,
            'clear' => $open && $own && $panel->hasClearChatAction(),
            'delete' => $open && $own && $panel->hasDeleteChatAction(),
            'leave' => $open && $chat->isGroup() && ! (method_exists($viewer, 'isOwnerOf') && $viewer->isOwnerOf($chat)),
        ]));
    }

    /**
     * The viewer's lists, and whether each holds the chat.
     *
     * @param  Collection<int, ContactList>  $lists
     * @return list<array{id: int, icon: string, name: string, depth: int, in: bool}>
     */
    public function lists(Model $viewer, Collection $lists, Conversation $chat): array
    {
        $contactLists = app(ContactLists::class);
        $holding = $contactLists->holding($viewer, $lists, $chat);

        return array_map(fn (array $row): array => [
            'id' => $row['list']->getKey(),
            'icon' => (string) $row['list']->icon,
            'name' => $row['list']->name,
            'depth' => $row['depth'],
            'in' => in_array($row['list']->getKey(), $holding, true),
        ], $contactLists->tree($lists));
    }

    private function waitsForReply(Model $viewer, Conversation $chat): bool
    {
        $delay = WaitingReplyDelay::from(Wirechat::settings($viewer)->waiting_reply_after)->seconds();

        return $delay !== null && app(AwaitingReply::class)->due($viewer, $delay, now(), $chat->getKey())['ids'] !== [];
    }
}
