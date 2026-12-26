<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Tests\Support\QueryProbe;

it('separates exact repetitions from repeated shapes without retaining bindings or replay queries', function () {
    [$first, $second] = User::factory(2)->create()->all();
    $external = 0;
    DB::listen(function (QueryExecuted $query) use (&$external) {
        $external++;
    });
    $probe = app(QueryProbe::class);
    expect(app(QueryProbe::class))->toBe($probe);
    [, $result] = $probe->measure(function () use ($first, $second) {
        foreach ([$first, $second, $first] as $user) {
            User::query()->where('email', $user->email)->firstOrFail();
        }
    }, profile: true);
    expect($result['queries'])->toBe(3)
        ->and($result['models'])->toBe(3)
        ->and($result['rows'])->toBe(3)
        ->and($result['hydration'][User::class]['repeated'])->toBe(1)
        ->and(array_unique(array_column($result['statements'], 'shape')))->toHaveCount(1)
        ->and(array_column($result['statements'], 'repeat_of'))->toBe([null, null, 1])
        ->and(json_encode($result, JSON_THROW_ON_ERROR))->not->toContain($first->email, $second->email)
        ->and($external)->toBe(9);

    expect(fn () => $probe->measure(fn () => throw new RuntimeException('fixture')))->toThrow(RuntimeException::class, 'fixture');
    User::count();
    [, $next] = $probe->measure(fn () => User::count());
    expect($next['queries'])->toBe(1)->and($next['models'])->toBe(0)->and($external)->toBe(11);
});

it('isolates plan captures, their limits and exceptions inside a single passive listener', function () {
    $probe = app(QueryProbe::class);
    $listeners = fn () => count(app('events')->getListeners(QueryExecuted::class));
    $registered = $listeners();
    foreach ([1, 2, 1] as $limit) {
        [$result, $queries] = $probe->captureSelects(function () {
            DB::select('select 1');
            User::count();

            return User::count();
        }, '"users"', $limit);
        expect($result)->toBe(0)->and($queries)->toHaveCount($limit)
            ->and($queries[0]->sql)->toContain('"users"')
            ->and($listeners())->toBe($registered);
    }

    expect(fn () => $probe->captureSelects(fn () => $probe->measure(fn () => User::count())))->toThrow(LogicException::class);
    expect(fn () => $probe->measure(fn () => $probe->captureSelects(fn () => User::count())))->toThrow(LogicException::class);
    [, $queries] = $probe->captureSelects(fn () => User::count());
    expect($queries)->toHaveCount(1)->and($listeners())->toBe($registered);
});
