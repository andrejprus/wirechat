<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Tests\Fixtures\History\StudyData;
use Wirechat\Wirechat\Tests\Support\PerformanceFixtures;
use Wirechat\Wirechat\Tests\TestCase;

uses(TestCase::class);

it('checks the cost of restoring visible keys separately from seeking a page', function (int $size) {
    PerformanceFixtures::guard();
    Queue::fake();
    $this->actingAs($me = User::factory()->create());
    $room = $me->createGroup('History reads');
    StudyData::seed($room, $room->addParticipant(User::factory()->create()), $size);
    $history = new MessageHistory($room);
    $middle = intdiv($size, 2);
    $target = $room->messages()->findOrFail($middle);
    $ids = range($middle - 45, $middle + 44);
    $out = getenv('WIRECHAT_HISTORY_READS_OUT');

    foreach ([false, true] as $analyzed) {
        if ($analyzed) {
            DB::statement('ANALYZE');
        }
        foreach ([
            'before' => $history->before($target->created_at, $target->id)->orderByDesc('created_at')->orderByDesc('id')->limit(21),
            'after' => $history->after($target->created_at, $target->id)->orderBy('created_at')->orderBy('id')->limit(21),
            'hydrate' => $room->messages()->useWritePdo()->whereKey($ids)->orderBy('created_at')->orderBy('id'),
            'by-key' => $room->messages()->useWritePdo()->whereKey($ids)->orderBy('id'),
        ] as $action => $query) {
            $plan = DB::select('EXPLAIN QUERY PLAN '.$query->toSql(), $query->getBindings())[0]->detail;
            $expected = match ($action) {
                'before' => range($middle - 1, $middle - 21),
                'after' => range($middle + 1, $middle + 21),
                default => $ids,
            };
            foreach (range(0, $out ? 7 : 1) as $run) {
                $start = hrtime(true);
                $rows = (clone $query)->get();
                if ($action === 'by-key') {
                    // SQL has already ordered ties by id. Use a stable chronological sort.
                    $rows = $rows->sortBy(fn ($row) => $row->getRawOriginal('created_at'))->values();
                }
                $ms = round((hrtime(true) - $start) / 1e6, 3);
                expect($rows->modelKeys())->toBe($expected);
                if ($run && $out) {
                    $row = compact('size', 'analyzed', 'action', 'plan', 'run', 'ms');
                    file_put_contents($out, json_encode($row, JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
                }
            }
        }
    }
})->with(fn () => getenv('WIRECHAT_HISTORY_READS_OUT') ? [100000, 1000000] : [1000]);
