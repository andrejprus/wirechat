<?php

namespace Wirechat\Wirechat\Queries;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Mute;

/**
 * The newest message that a member is to hear of, decided as the notifications are.
 * Reading a chat does not change it. A page asks every few seconds, so when nothing
 * is new it costs one query.
 */
final class AudibleMessage
{
    /** What is older is no news to a page. */
    public const int MINUTES = 10;

    private const int CANDIDATES = 50;

    public function __construct(
        private readonly Panel $panel,
        private readonly Model $user,
        private readonly UserSettings $settings,
    ) {}

    /** Whether the account wants to hear of this chat. A first contact waits quietly in Requests. */
    public static function announces(Conversation $conversation, UserSettings $settings): bool
    {
        if ($conversation->isPrivate() && $conversation->hasActiveMessageRequest()) {
            return false;
        }

        return $conversation->isGroup()
            ? $settings->group_message_notifications_enabled
            : $settings->direct_message_notifications_enabled;
    }

    public function newest(): ?Message
    {
        if (! $this->settings->notifications_enabled || ! $this->settings->sound_enabled) {
            return null;
        }

        $message = Wirechat::messageModel();
        $memberships = Wirechat::participantModelClass()::query()->whereParticipantable($this->user);

        $recent = Wirechat::messageModelClass()::query()
            ->whereIn($message->qualifyColumn('conversation_id'), (clone $memberships)->select('conversation_id'))
            ->where($message->qualifyColumn('created_at'), '>', now()->subMinutes(self::MINUTES))
            ->whereIsNotOwnedBy($this->user)
            ->notMembership()
            ->orderByDesc($message->qualifyColumn('created_at'))
            ->orderByDesc($message->getQualifiedKeyName())
            ->limit(self::CANDIDATES)
            ->get()
            // A notice of the chat, and the later parts of a long text, are not announced.
            ->reject(static fn (Message $found): bool => isset($found->meta['service']) || ($found->meta['split']['part'] ?? 1) > 1);

        if ($recent->isEmpty()) {
            return null;
        }

        $ids = $recent->pluck('conversation_id')->unique()->values()->all();
        $members = $memberships->whereIn('conversation_id', $ids)->get()->keyBy('conversation_id');
        // A chat that the panel does not list, such as a closed group, is not heard of either.
        $conversations = $this->panel
            ->applyConversationsQueryModifier(Wirechat::conversationModelClass()::query()->whereKey($ids), $this->user)
            ->get()
            ->keyBy->getKey();

        $heard = [];
        foreach ($recent as $found) {
            $id = $found->conversation_id;
            $member = $members->get($id);
            $conversation = $conversations->get($id);

            if ($member === null || ! $conversation instanceof Conversation || Mute::silences($member, $found)) {
                continue;
            }

            if ($heard[$id] ??= self::announces($conversation, $this->settings) && Access::viewChat($this->user, $conversation)) {
                return $found;
            }
        }

        return null;
    }
}
