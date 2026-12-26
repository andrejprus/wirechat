<?php

require_once __DIR__.'/Support.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

uses(BenchCase::class);

/** CPU time of this process (user + system), so that load from others counts less. */
function cpuMs(): float
{
    $u = getrusage();

    return ($u['ru_utime.tv_sec'] + $u['ru_stime.tv_sec']) * 1e3 + ($u['ru_utime.tv_usec'] + $u['ru_stime.tv_usec']) / 1e3;
}

it('times the chat list rows before and after', function () {
    test()->actingAs(User::findOrFail(ME));
    $class = Wirechat::conversationModelClass();
    $class::resolveRelationUsing('byKey', fn ($c) => $c->hasOne(Wirechat::messageModelClass(), 'conversation_id')->latestOfMany());
    $ids = range(1, 10);

    $variants = [
        'before: latestOfMany' => fn () => $class::query()->whereIn('id', $ids)->with('byKey.participant.participantable')->get()->pluck('byKey.id', 'id'),
        'relation: ofMany(date, id)' => fn () => $class::query()->whereIn('id', $ids)->with('lastMessage.participant.participantable')->get()->pluck('lastMessage.id', 'id'),
        'after: list lookup' => function () use ($class, $ids) {
            $listed = $class::query()->whereIn('id', $ids)->withLastMessageId()->get();
            $class::loadLastMessages($listed);

            return $listed->pluck('lastMessage.id', 'id');
        },
        'lazy before' => fn () => [1 => $class::find(1)->byKey?->id],
        'lazy after' => fn () => [1 => $class::find(1)->lastMessage?->id],
    ];

    $measure = function (string $case) use ($variants) {
        $wall = $cpu = $results = $queries = [];
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });
        foreach (range(0, 9) as $round) {
            foreach ($variants as $name => $run) {
                $count = 0;
                $c = cpuMs();
                $t = hrtime(true);
                $results[$name] = $run();
                if ($round) {
                    $wall[$name][] = (hrtime(true) - $t) / 1e6;
                    $cpu[$name][] = cpuMs() - $c;
                }
                $queries[$name] = $count;
            }
        }
        foreach ($wall as $name => $values) {
            sort($values);
            sort($cpu[$name]);
            fwrite(STDERR, sprintf("%-18s %-28s queries %d  wall median %8.2f min %8.2f  cpu median %8.2f min %8.2f\n", $case, $name, $queries[$name], $values[4], $values[0], $cpu[$name][4], $cpu[$name][0]));
        }
    };

    $measure('as seeded');

    // Worst case of the lookup: the viewer cleared the long chat and nothing is newer.
    DB::beginTransaction();
    DB::table(Wirechat::participantModelTable())->where('conversation_id', 1)->where('participantable_id', ME)
        ->update(['conversation_cleared_at' => '2030-01-01 00:00:00', 'conversation_deleted_at' => null]);
    $measure('long chat cleared');
    DB::rollBack();

    expect(true)->toBeTrue();
});
