<?php

require_once __DIR__.'/Support.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;

uses(BenchCase::class);

it('times the forms of lastMessage', function () {
    test()->actingAs(User::findOrFail(ME));
    $class = Wirechat::conversationModelClass();
    $message = Wirechat::messageModelClass();
    $class::resolveRelationUsing('byId', fn ($c) => $c->hasOne($message, 'conversation_id')->latestOfMany());
    $class::resolveRelationUsing('byDate', fn ($c) => $c->hasOne($message, 'conversation_id')->ofMany(['created_at' => 'max', 'id' => 'max']));
    $class::resolveRelationUsing('byWindow', fn ($c) => $c->hasOne($message, 'conversation_id')->latest('created_at')->latest('id')->limit(1));

    $listed = fn () => $class::query()->whereIn('id', range(1, 10));
    $table = Wirechat::conversationModelTable();
    $messages = Wirechat::messageModelTable();

    $sites = [];
    foreach (['byId', 'byDate', 'byWindow'] as $relation) {
        $sites["$relation eager"] = fn () => $listed()->with($relation)->get()->pluck("$relation.id", 'id')->all();
        $sites["$relation lazy"] = fn () => [1 => $class::find(1)->$relation?->id];
    }
    // A bounded lookup per listed conversation.
    $sites['correlated eager'] = function () use ($listed, $message, $table, $messages) {
        $ids = $listed()->select("$table.id")->addSelect(['last_id' => $message::query()->select("$messages.id")
            ->whereColumn("$messages.conversation_id", "$table.id")->orderByDesc("$messages.created_at")->orderByDesc("$messages.id")->limit(1)])
            ->get();
        $found = $message::query()->whereKey($ids->pluck('last_id')->filter()->all())->get();

        return $ids->pluck('last_id', 'id')->all();
    };

    $statements = [];
    $on = false;
    DB::listen(function ($q) use (&$statements, &$on) {
        if ($on) {
            $statements[] = [$q->sql, $q->bindings];
        }
    });
    $results = [];
    foreach ($sites as $name => $run) {
        $statements = [];
        $on = true;
        $results[$name] = $run();
        $on = false;
        $ms = [];
        foreach (range(0, (int) (getenv('BENCH_REPEAT') ?: 15)) as $i) {
            $started = hrtime(true);
            foreach ($statements as [$sql, $b]) {
                DB::select($sql, $b);
            }
            if ($i) {
                $ms[] = (hrtime(true) - $started) / 1e6;
            }
        }
        sort($ms);
        fwrite(STDERR, sprintf("%-18s median %8.2f  min %8.2f\n", $name, $ms[intdiv(count($ms), 2)], $ms[0]));
        if (getenv('BENCH_PLANS') && str_contains($name, 'by') !== false) {
            foreach ($statements as [$sql, $b]) {
                fwrite(STDERR, "$sql\n");
                foreach (DB::select('explain query plan '.$sql, $b) as $row) {
                    fwrite(STDERR, "  [{$row->id}<{$row->parent}] {$row->detail}\n");
                }
            }
        }
    }
    // Ids and dates rise together in this data, so every form picks the same rows.
    $expected = array_filter($results['byId eager']);
    expect(array_filter($results['byDate eager']))->toEqual($expected)
        ->and(array_filter($results['byWindow eager']))->toEqual($expected)
        ->and(array_filter($results['correlated eager']))->toEqual($expected);
});
