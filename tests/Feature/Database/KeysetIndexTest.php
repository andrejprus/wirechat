<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Queries\MessageHistory;

it('seeks to tied history boundaries in either direction with a package or equivalent host key', function (bool $host) {
    expect(DB::getDriverName())->toBe('sqlite')->and(DB::getDatabaseName())->toBe(':memory:');
    $messages = Wirechat::messageModelTable();
    $viewer = User::factory()->create();
    $chat = $viewer->createGroup('History');
    $author = $chat->participant($viewer)->getKey();
    $this->actingAs($viewer);

    if ($host) {
        Schema::table($messages, function (Blueprint $table) {
            $table->dropIndex(Wirechat::formatTableName('messages_conv_date_idx'));
            $table->index(['conversation_id', 'created_at'], 'host_timeline');
        });
        (require __DIR__.'/../../../database/migrations/2026_12_25_000002_add_wirechat_performance_indexes.php')->up();
        expect(Schema::hasIndex($messages, Wirechat::formatTableName('messages_conv_date_idx')))->toBeFalse();
    }

    $stamp = fn (int $id) => gmdate('Y-m-d H:i:s', 1700000000 + intdiv($id - 1, 4));
    foreach (array_chunk(range(1, 2048), 128) as $ids) {
        DB::table($messages)->insert(array_map(fn ($id) => [
            'id' => $id, 'conversation_id' => $chat->getKey(), 'participant_id' => $author,
            'created_at' => $stamp($id), 'body' => 'sample',
        ], $ids));
    }

    $history = new MessageHistory($chat);
    $cursor = 1026;
    expect($history->olderPage($stamp($cursor), $cursor, 20)->modelKeys())->toBe(range(1025, 1006))
        ->and($history->newerPage($stamp($cursor), $cursor, 20)->modelKeys())->toBe(range(1027, 1046))
        ->and($history->newerPage($stamp($cursor), $cursor, 20, inclusive: true)->modelKeys())->toBe(range(1026, 1045));
    foreach ([false, true] as $analyze) {
        if ($analyze) {
            DB::statement('analyze');
        }
        foreach ([
            [$history->before($stamp($cursor), $cursor)->latest()->latest('id'), range($cursor - 1, $cursor - 20)],
            [$history->after($stamp($cursor), $cursor)->oldest()->oldest('id'), range($cursor + 1, $cursor + 20)],
            [$history->after($stamp($cursor), $cursor, true)->oldest()->oldest('id'), range($cursor, $cursor + 19)],
        ] as [$query, $expected]) {
            $base = $query->limit(20)->toBase();
            $plan = DB::select('explain query plan '.$base->toSql(), $base->getBindings());
            $root = collect($plan)->first(fn ($node) => $node->parent === 0 && str_contains($node->detail, $messages));
            expect($base->offset)->toBeNull()
                ->and($root?->detail)->toContain('SEARCH ', 'conversation_id=?', 'created_at')
                ->and(implode("\n", array_column($plan, 'detail')))->not->toContain('TEMP B-TREE FOR ORDER BY')
                ->and($query->pluck('id')->all())->toBe($expected);
        }
    }
})->with(['default' => false, 'implicit rowid tie-breaker' => true]);
