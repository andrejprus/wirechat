<?php

namespace Wirechat\Wirechat\Tests\Fixtures\History;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;

/** SQLite generates the rows directly, without allocating a million PHP models. */
final class StudyData
{
    /** @return array{size: int, first: int, last: int} */
    public static function group(User $me, User $peer, int $size): array
    {
        $room = $me->createGroup('History study');
        self::seed($room, $room->addParticipant($peer), $size);
        $room->participant($me)->update(['conversation_read_at' => now()]);
        $rows = DB::table(Wirechat::messageModelTable())->where('conversation_id', $room->getKey());

        return ['size' => $rows->count(), 'first' => $rows->min('id'), 'last' => $rows->max('id')];
    }

    public static function seed(Conversation $room, Participant $author, int $size): void
    {
        $database = DB::connection()->getDatabaseName();
        $root = getenv('WIRECHAT_RENDERING_FIXTURE');
        if (DB::getDriverName() !== 'sqlite'
            || ($database !== ':memory:' && (! $root || $database !== $root.'/data.sqlite' || PHP_SAPI !== 'cli'))
            || $room->getKey() !== $author->conversation_id
            || ! in_array($size, [1000, 100000, 1000000], true)) {
            throw new LogicException('Expected an isolated history fixture.');
        }

        $table = Wirechat::messageModelTable();
        if (DB::table($table)->where('conversation_id', $room->getKey())->exists()) {
            throw new LogicException('Seed a new conversation only.');
        }
        $quoted = DB::connection()->getQueryGrammar()->wrapTable($table);
        // Put midnight at the jump target in the short browser check.
        $origin = $size === 1000 ? '2025-01-01 19:50:00' : '2025-01-01';
        // Tied pairs, ascending across days, short bubbles and wrapped text.
        DB::statement(<<<SQL
            WITH RECURSIVE seq(n) AS (
                VALUES(1) UNION ALL SELECT n + 1 FROM seq WHERE n < CAST(? AS INTEGER)
            )
            INSERT INTO $quoted (conversation_id, participant_id, body, created_at, updated_at)
            SELECT ?, ?, 'History ' || n || CASE
                WHEN n % 11 = 0 THEN char(10) || 'A longer message about the plan for the next release. '
                    || 'Please review the changes to the timeline and share any questions with the team.'
                    || char(10) || 'Thank you for reading the entire note.'
                WHEN n % 3 = 0 THEN char(10) || 'Second line' ELSE '' END,
                datetime(?, '+' || ((n - 1) / 2 * 60) || ' seconds'),
                datetime(?, '+' || ((n - 1) / 2 * 60) || ' seconds')
            FROM seq
            SQL, [$size, $room->getKey(), $author->getKey(), $origin, $origin]);
    }
}
