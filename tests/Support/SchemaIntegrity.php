<?php

namespace Wirechat\Wirechat\Tests\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * Read-only, single-connection checks for a migrated fixture. Count physical
 * rows, including exited participants and soft-deleted reply parents. Only
 * known package morph targets are checked. Host actors may live elsewhere.
 */
final readonly class SchemaIntegrity
{
    public function __construct(private Connection $db) {}

    /** @return array<string, int|null> Null means the optional reaction table was absent. */
    public function counts(): array
    {
        $conversation = Wirechat::conversationModel();
        $group = Wirechat::groupModel();
        $participant = Wirechat::participantModel();
        $message = Wirechat::messageModel();
        $invite = Wirechat::inviteModel();
        $joinRequest = Wirechat::joinRequestModel();
        $attachment = Wirechat::attachmentModel();
        $action = Wirechat::actionModel();
        $reaction = Wirechat::messageReactionModel();
        $hasReactions = $this->db->getSchemaBuilder()->hasTable($reaction->getTable());

        return [
            'duplicate_memberships' => $this->duplicates($participant, 'conversation_id', 'participantable_id', 'participantable_type'),
            'duplicate_group_conversations' => $this->duplicates($group, 'conversation_id'),
            'duplicate_setting_owners' => $this->duplicates(Wirechat::settingModel(), 'owner_type', 'owner_id'),
            'duplicate_invite_tokens' => $this->duplicates($invite, 'token'),
            'duplicate_reactions' => $hasReactions ? $this->duplicates($reaction, 'message_id', 'participant_id') : null,

            'participants_missing_conversation' => $this->missing($participant, 'conversation_id', $conversation),
            'messages_missing_conversation' => $this->missing($message, 'conversation_id', $conversation),
            'messages_missing_participant' => $this->missing($message, 'participant_id', $participant),
            'replies_missing_message' => $this->missing($message, 'reply_id', $message),
            'requests_missing_conversation' => $this->missing(Wirechat::messageRequestModel(), 'conversation_id', $conversation),
            'reactions_missing_message' => $hasReactions ? $this->missing($reaction, 'message_id', $message) : null,
            'reactions_missing_participant' => $hasReactions ? $this->missing($reaction, 'participant_id', $participant) : null,

            'groups_missing_conversation' => $this->missing($group, 'conversation_id', $conversation),
            'join_requests_missing_invite' => $this->missing($joinRequest, 'invite_id', $invite),
            'join_requests_missing_group' => $this->missing($joinRequest, 'joinable_id', $group, 'joinable_type'),
            'invites_missing_group' => $this->missing($invite, 'inviteable_id', $group, 'inviteable_type'),
            'attachments_missing_message' => $this->missing($attachment, 'attachable_id', $message, 'attachable_type'),
            'attachments_missing_group' => $this->missing($attachment, 'attachable_id', $group, 'attachable_type'),
            'actions_missing_message' => $this->missing($action, 'actionable_id', $message, 'actionable_type'),
            'actions_missing_participant' => $this->missing($action, 'actionable_id', $participant, 'actionable_type'),
            'actions_missing_participant_actor' => $this->missing($action, 'actor_id', $participant, 'actor_type'),

            // Each individual FK can be valid while the two conversations differ.
            'messages_wrong_conversation' => $this->db->table($message->getTable(), 'm')
                ->join($participant->getTable().' as p', 'p.id', '=', 'm.participant_id')
                ->whereColumn('m.conversation_id', '<>', 'p.conversation_id')->count(),
            'replies_wrong_conversation' => $this->db->table($message->getTable(), 'm')
                ->join($message->getTable().' as p', 'p.id', '=', 'm.reply_id')
                ->whereColumn('m.conversation_id', '<>', 'p.conversation_id')->count(),
            'reactions_wrong_conversation' => $hasReactions ? $this->db->table($reaction->getTable(), 'r')
                ->join($message->getTable().' as m', 'm.id', '=', 'r.message_id')
                ->join($participant->getTable().' as p', 'p.id', '=', 'r.participant_id')
                ->whereColumn('m.conversation_id', '<>', 'p.conversation_id')->count() : null,
            'group_conversations_missing_group' => $this->db->table($conversation->getTable(), 'c')
                ->leftJoin($group->getTable().' as g', 'g.conversation_id', '=', 'c.id')
                ->where('c.type', ConversationType::GROUP)->whereNull('g.id')->count(),
            'groups_wrong_conversation_type' => $this->db->table($group->getTable(), 'g')
                ->join($conversation->getTable().' as c', 'c.id', '=', 'g.conversation_id')
                ->where('c.type', '<>', ConversationType::GROUP)->count(),
        ];
    }

    /** Count repeated keys, independently of how many rows share each key. */
    private function duplicates(Model $model, string ...$columns): int
    {
        $duplicates = $this->db->table($model->getTable())
            ->selectRaw('1')->groupBy(...$columns)->havingRaw('count(*) > 1');

        return $this->db->query()->fromSub($duplicates, 'duplicates')->count();
    }

    private function missing(Model $child, string $key, Model $parent, ?string $type = null): int
    {
        $parentKey = 'p.'.$parent->getKeyName();
        $query = $this->db->table($child->getTable(), 'c')
            ->leftJoin($parent->getTable().' as p', $parentKey, '=', 'c.'.$key)
            ->whereNotNull('c.'.$key)->whereNull($parentKey);

        if ($type !== null) {
            $query->whereIn('c.'.$type, array_unique([$parent->getMorphClass(), $parent::class]));
        }

        return $query->count();
    }
}
