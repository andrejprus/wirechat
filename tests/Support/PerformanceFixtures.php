<?php

namespace Wirechat\Wirechat\Tests\Support;

use App\Models\User;
use Illuminate\Cache\ArrayStore;
use Illuminate\Support\Facades\DB;
use LogicException;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\Participant;

/** Synthetic rows for scaled reads. Only the test suite uses bulk inserts. */
final class PerformanceFixtures
{
    public static function guard(): void
    {
        if (DB::getDefaultConnection() !== 'testbench' || DB::getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:' || ! cache()->getStore() instanceof ArrayStore) {
            throw new LogicException('Expected isolated Testbench storage.');
        }
    }

    /** The caller can send just one batch at a time, including in the 100k case. */
    public static function messages(Participant $author, int $count, int $offset = 0, int $days = 1, bool $ties = true): void
    {
        self::guard();
        $start = now()->startOfDay()->subDays($ties ? $days : 2)->getTimestamp();
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $number = $i + $offset;
            $time = gmdate('Y-m-d H:i:s', $start + ($number % $days) * 86400 + intdiv($number, $days * ($ties ? 2 : 1)));
            $rows[] = [
                'conversation_id' => $author->conversation_id, 'participant_id' => $author->getKey(),
                'body' => "Sample $number", 'created_at' => $time, 'updated_at' => $time,
            ];
            if (count($rows) === 150 || $i === $count - 1) {
                DB::table(Wirechat::messageModelTable())->insert($rows);
                $rows = [];
            }
        }
    }

    /** Grow a group to exactly $size, with one account and one participant per member. */
    public static function members(Conversation $group, int $size): void
    {
        self::guard();
        $firstId = User::query()->max('id') + 1;
        $missing = $size - $group->participants()->count();
        $users = $members = [];
        for ($i = 0; $i < $missing; $i++) {
            $id = $firstId + $i;
            $users[] = ['id' => $id, 'name' => "Member $id", 'email' => "member$id@example.test", 'password' => 'unused', 'email_verified_at' => now()];
            $members[] = [
                'conversation_id' => $group->id, 'participantable_id' => $id, 'participantable_type' => (new User)->getMorphClass(),
                'role' => ParticipantRole::PARTICIPANT->value, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($users, 100) as $batch) {
            User::query()->insert($batch);
        }
        foreach (array_chunk($members, 100) as $batch) {
            $group->participants()->insert($batch);
        }
    }

    /** Fresh in-memory database, local integer keys and equal sort dates. */
    public static function dialogs(User $me, int $size): void
    {
        self::guard();
        $type = $me->getMorphClass();
        $dates = ['created_at' => now(), 'updated_at' => now()];
        $users = $dialogs = $members = $messages = [];
        for ($id = Conversation::count() + 1; $id <= $size; $id++) {
            $peer = $id + 1;
            $users[] = ['id' => $peer, 'name' => "Peer $peer", 'email' => "peer$peer@example.test", 'password' => 'unused'];
            $dialogs[] = ['id' => $id, 'type' => ConversationType::PRIVATE->value] + $dates;
            foreach ([$me->getKey(), $peer] as $n => $userId) {
                $members[] = [
                    'id' => $id * 2 - 1 + $n, 'conversation_id' => $id,
                    'participantable_id' => $userId, 'participantable_type' => $type, 'role' => ParticipantRole::PARTICIPANT->value,
                ] + $dates;
            }
            $messages[] = ['conversation_id' => $id, 'participant_id' => $id * 2, 'body' => "Sample $id"] + $dates;
        }
        foreach ([$me->getTable() => $users, Wirechat::conversationModelTable() => $dialogs, Wirechat::participantModelTable() => $members, Wirechat::messageModelTable() => $messages] as $table => $rows) {
            foreach (array_chunk($rows, 100) as $batch) {
                DB::table($table)->insert($batch);
            }
        }
    }

    public static function invites(User $me, Conversation $chat, int $count): void
    {
        self::guard();
        $panel = testPanelProvider();
        $sender = $chat->participant($me);
        $group = $chat->group;
        for ($i = 0; $i < $count; $i++) {
            $link = $group->inviteLinks()->create([
                'panel_id' => $panel->getId(), 'token' => Invite::generateToken(),
                'created_by_id' => $me->getKey(), 'created_by_type' => $me->getMorphClass(),
            ]);
            $chat->messages()->forceCreate([
                'participant_id' => $sender->getKey(), 'body' => $panel->inviteRouteIfRegistered($link->token),
            ]);
        }
    }
}
