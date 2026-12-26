<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use App\Models\User;
use Illuminate\Support\Carbon;
use Wirechat\Wirechat\Enums\Actions;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

/** Ordered, deterministic skew. No factory events, files, network, or seeding time in the measurements. */
final class Workload
{
    public const string AT = '2026-03-01 12:00:00';

    public static function seed(Experiment $run, int $n): void
    {
        Carbon::setTestNow(self::AT);
        $stamp = fn ($i) => gmdate('Y-m-d H:i:s', 1767225600 + $i);
        $run->insert(Wirechat::conversationModelTable(), $n, fn ($i) => [
            'id' => $i, 'type' => 'group', 'created_at' => $stamp(intdiv($i, 2)), 'updated_at' => $stamp(intdiv($i, 2)),
        ]);
        $run->insert(Wirechat::groupModelTable(), $n, fn ($i) => ['id' => $i, 'conversation_id' => $i, 'name' => 'Group '.$i]);
        // Four rosters per dialog on average. A dense actor and a sparse actor,
        // two large groups with 1% and 90% exits, and many tiny groups.
        $run->insert(Wirechat::participantModelTable(), 4 * $n, function ($i) use ($n, $stamp) {
            $id = ($i - 1) % $n + 1;
            $section = intdiv($i - 1, $n);
            $conversation = $section < 2 ? $id : $section - 1;
            $actor = match ($section) {
                0 => 1,
                1 => $id <= 10 ? 2 : $n + $id + 2,
                default => $id + 2,
            };
            $past = $section >= 2 && $id % 100 < ($section === 2 ? 1 : 90);

            return [
                'id' => $i, 'conversation_id' => $conversation,
                'participantable_type' => User::class, 'participantable_id' => $actor,
                'role' => $section === 0 ? 'owner' : 'participant',
                'exited_at' => $past ? self::AT : null,
                'created_at' => $stamp($id), 'updated_at' => $stamp($past ? $id + $n : $id),
            ];
        });
        $run->insert(Wirechat::messageModelTable(), $n, fn ($i) => [
            'id' => $i, 'conversation_id' => $i, 'participant_id' => $n + $i,
            'created_at' => $stamp($i), 'updated_at' => $stamp($i), 'body' => 'Sample',
        ]);
        $run->insert(Wirechat::actionModelTable(), $n, fn ($i) => [
            'id' => $i, 'actionable_id' => $i, 'actionable_type' => Message::class,
            'type' => $i % 5 === 0 ? 'archive' : 'delete',
            'actor_id' => $n + $i, 'actor_type' => Participant::class,
        ]);
        $run->insert(Wirechat::joinRequestModelTable(), 2 * $n, fn ($i) => [
            'id' => $i, 'joinable_id' => $i <= $n ? 1 : $i - $n, 'joinable_type' => Group::class,
            'requester_id' => 3 * $n + $i, 'requester_type' => User::class, 'created_at' => $stamp($i),
            'status' => $i % 5 === 0 ? 'dismissed' : 'pending',
        ]);
        $run->insert(Wirechat::inviteModelTable(), $n, fn ($i) => [
            'id' => $i, 'panel_id' => 'main', 'token' => 'token-'.$i,
            'inviteable_type' => Group::class, 'inviteable_id' => intdiv($i - 1, 10) + 1,
            'created_by_type' => User::class, 'created_by_id' => 1, 'is_primary' => $i % 10 === 1,
            'revoked_at' => $i % 10 === 3 ? self::AT : null, 'created_at' => $stamp($i),
        ]);
        $run->insert(Wirechat::messageReactionModelTable(), $n, fn ($i) => [
            'id' => $i, 'message_id' => $i, 'participant_id' => $i, 'emoji' => '❤️',
        ]);
    }

    /** A single busy group among 10,000, with four messages per second. */
    public static function appendHistory(Experiment $run, int $groups, int $rows = 200000): void
    {
        $author = $groups + 1;
        $stamp = fn ($i) => gmdate('Y-m-d H:i:s', 1769904000 + intdiv($i - 1, 4));
        $run->insert(Wirechat::messageModelTable(), $rows, fn ($i) => [
            'id' => 1000000 + $i, 'conversation_id' => 1, 'participant_id' => $i % 3 === 0 ? $author : 1,
            'reply_id' => $i % 10 === 0 ? 1000000 + $i - 1 : null, 'body' => 'sample '.$i,
            'created_at' => $stamp($i), 'updated_at' => $stamp($i),
        ]);
        $run->insert(Wirechat::messageReactionModelTable(), intdiv($rows, 4), fn ($i) => [
            'id' => 1000000 + $i, 'message_id' => 1000000 + 4 * $i, 'participant_id' => $author, 'emoji' => '❤️',
        ]);
        $run->insert(Wirechat::actionModelTable(), 500, fn ($i) => [
            'id' => 1000000 + $i, 'actionable_id' => 1000001 + $rows - $i, 'actionable_type' => Message::class,
            'type' => 'delete', 'actor_id' => $author, 'actor_type' => Participant::class,
        ]);
        $run->db->table(Wirechat::participantModelTable())->where('id', $author)
            ->update(['conversation_read_at' => $stamp($rows - 600)]);
    }

    /** Mirrors Chats::loadConversationIds with no search, cursor, or host modifier. */
    public static function dialogs(User $viewer): object
    {
        return Conversation::query()->whereHasParticipant($viewer->getKey(), $viewer->getMorphClass())
            ->whereIn('type', [ConversationType::GROUP, ConversationType::SELF, ConversationType::PRIVATE])
            ->where(fn ($query) => $query->where('type', '<>', ConversationType::PRIVATE)->orHas('participants', '=', 2))
            ->withoutDeleted()->withoutBlanks()
            ->orderByDesc('updated_at')->orderByDesc('created_at')->orderByDesc('id')
            ->select(['id', 'updated_at', 'created_at'])->limit(11);
    }

    public static function reads(Experiment $run, int $n): array
    {
        $dense = $run->viewer(1);
        $queries['list_dense'] = self::dialogs($dense)->toBase();
        $queries['membership'] = Participant::query()->whereParticipantable($dense)->select('conversation_id')->orderBy('conversation_id');
        $viewer = $run->viewer(2);
        $queries['list_sparse'] = self::dialogs($viewer)->toBase();
        $queries['last_visible'] = Conversation::query()->whereKey([1, 2, 3, 4, 5])->withLastMessageId()->orderBy('id');
        $queries['reaction'] = Wirechat::messageReactionModelClass()::query()->where('message_id', 13)->orderBy('id');
        $queries['action'] = Wirechat::actionModelClass()::query()->where('actionable_id', 7)->where('actionable_type', Message::class)
            ->where('type', Actions::DELETE)->where('actor_id', $n + 7)->where('actor_type', Participant::class);
        $queries['invite_tokens'] = Invite::query()->where('panel_id', 'main')->whereIn('token', array_map(fn ($i) => 'token-'.$i, range(1, 100)))->orderBy('id');
        $queries['invite_list'] = Group::findOrFail(1)->inviteLinks()->active()->where('panel_id', 'main')->additional()->latest('id')->limit(4);
        $group = Group::findOrFail(1);
        $queries['pending_page'] = $group->pendingJoinRequests()->latest()->orderByDesc('id')->limit(6)->select('id');
        $queries['pending_one'] = $group->pendingJoinRequests()->where('requester_type', User::class)
            ->where('requester_id', 3 * $n + 1)->latest('id')->limit(1);
        $queries['pending_count'] = $group->pendingJoinRequests()->selectRaw('count(*) as aggregate');
        foreach ([1 => 'active', 2 => 'churn'] as $id => $pattern) {
            $conversation = Conversation::findOrFail($id);
            $queries['roster_'.$pattern] = $conversation->participants()->orderBy('id')->limit(6);
            $queries['count_'.$pattern] = $conversation->participants()->selectRaw('count(*) as aggregate');
            $queries['past_'.$pattern] = $conversation->participants()->withoutGlobalScopes()
                ->where(fn ($q) => $q->whereNotNull('exited_at')->orWhereHas('actions', fn ($a) => $a->whereIn('type', [Actions::REMOVED_BY_ADMIN->value, ...Actions::bannedValues()])))
                ->latest('updated_at')->orderBy('id')->limit(11);
            $nonOwners = $conversation->participants()->withoutParticipantable($dense)
                ->where('role', '!=', ParticipantRole::OWNER)->toBase();
            $queries['delete_count_'.$pattern] = (clone $nonOwners)->selectRaw('count(*) as aggregate');
            $queries['delete_exists_'.$pattern] = $run->db->query()->selectRaw(
                'exists ('.$nonOwners->toSql().') as aggregate', $nonOwners->getBindings()
            );
        }

        return $queries;
    }
}
