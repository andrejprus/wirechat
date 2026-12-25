<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;

function lookupIndexMigration(): object
{
    return include __DIR__.'/../../database/migrations/2026_12_25_000003_add_wirechat_lookup_indexes.php';
}

/** @return array<string, array{string, list<string>}> */
function lookupIndexes(): array
{
    return [
        'actions_target_type_idx' => [Wirechat::actionModelTable(), ['actionable_id', 'actionable_type', 'type']],
        'messages_participant_idx' => [Wirechat::messageModelTable(), ['participant_id']],
        'reactions_participant_idx' => [Wirechat::messageReactionModelTable(), ['participant_id']],
    ];
}

/**
 * SQLite plan lines of every statement the request reads actions with.
 *
 * @return list<string>
 */
function actionPlanLines(Closure $request): array
{
    $statements = [];
    $listening = true;
    DB::listen(function ($query) use (&$statements, &$listening): void {
        if ($listening && str_starts_with($query->sql, 'select') && str_contains($query->sql, '"'.Wirechat::actionModelTable().'"')) {
            $statements[] = [$query->sql, $query->bindings];
        }
    });

    $request();
    $listening = false;

    $lines = [];

    foreach ($statements as [$sql, $bindings]) {
        foreach (DB::select('explain query plan '.$sql, $bindings) as $row) {
            if (str_contains($row->detail, Wirechat::actionModelTable())) {
                $lines[] = $row->detail;
            }
        }
    }

    return $lines;
}

it('looks up the actions of a record by that record, not by the action type', function (string $screen) {
    $user = User::factory()->create();
    $conversation = $user->createConversationWith(User::factory()->create());
    $user->sendMessageTo($conversation, 'hello');
    $this->actingAs($user);

    // No ANALYZE: a new installation has no planner statistics.
    $lines = actionPlanLines(fn () => $screen === 'chat list'
        ? Livewire::test(Chats::class)
        : Livewire::test(Chat::class, ['conversation' => $conversation->id]));

    expect($lines)->not->toBeEmpty();

    foreach ($lines as $line) {
        expect($line)->not->toContain('_type_index (type=?)');
    }

    expect(implode("\n", $lines))->toContain(Wirechat::formatTableName('actions_target_type_idx'));
})->with(['chat list', 'chat']);

it('finds the messages and reactions of a participant without reading the whole table', function (string $name) {
    [$table] = lookupIndexes()[$name];

    $plan = DB::select("explain query plan select id from {$table} where participant_id = ?", [1]);

    expect($plan[0]->detail)->toContain(Wirechat::formatTableName($name));
})->with(['messages_participant_idx', 'reactions_participant_idx']);

it('adds the lookup indexes, can run again and removes only them', function () {
    lookupIndexMigration()->up();

    foreach (lookupIndexes() as $name => [$table]) {
        expect(Schema::hasIndex($table, Wirechat::formatTableName($name)))->toBeTrue($name);
    }

    lookupIndexMigration()->down();

    foreach (lookupIndexes() as $name => [$table, $columns]) {
        expect(Schema::hasIndex($table, $columns))->toBeFalse($name);
    }

    expect(Schema::hasIndex(Wirechat::actionModelTable(), ['type']))->toBeTrue()
        ->and(Schema::hasIndex(Wirechat::actionModelTable(), ['actionable_id', 'actionable_type']))->toBeTrue();
});
