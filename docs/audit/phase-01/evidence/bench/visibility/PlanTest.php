<?php

require_once __DIR__.'/Support.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Models\Scopes\WithoutRemovedMessages;

uses(BenchCase::class);

/** @return array<string, Closure> real call sites */
function benchSites(): array
{
    $me = User::findOrFail(ME);
    $conversation = fn (int $id = 1) => Wirechat::conversationModelClass()::findOrFail($id);
    $listed = fn () => Wirechat::conversationModelClass()::query()->whereIn('id', range(1, 10));

    return [
        'message page (latest 20)' => fn () => $conversation()->messages()->orderByDesc('created_at')->orderByDesc('id')->take(20)->get(),
        'load older (deep)' => fn () => $conversation()->messages()->where(fn ($q) => $q->where('created_at', '<', '2026-02-01 00:00:00')
            ->orWhere(fn ($q) => $q->where('created_at', '2026-02-01 00:00:00')->where('id', '<', 1000)))->orderByDesc('created_at')->orderByDesc('id')->take(20)->get(),
        'can load older (exists)' => fn () => $conversation()->messages()->where('created_at', '<', '2026-02-01 00:00:00')->exists(),
        'messages()->count()' => fn () => $conversation()->messages()->count(),
        'last message (10 listed)' => fn () => $listed()->with('lastMessage')->get(),
        'unread count (10 listed)' => fn () => $listed()->withUnreadCountFor($me)->get(),
        'unread exists (10 listed)' => fn () => $listed()->withUnreadExistsFor($me)->get(),
        'total unread' => fn () => Wirechat::conversationModelClass()::getTotalUnreadCountFor($me),
        'chat list component' => fn () => Livewire::test(Chats::class),
        'chat list search' => fn () => Livewire::test(Chats::class)->set('search', 'User 1'),
        'chat component (open)' => fn () => Livewire::test(Chat::class, ['conversation' => 1]),
    ];
}

it('explains and times', function () {
    Storage::fake(Wirechat::storage()->disk());
    Queue::fake();
    testPanelProvider()->attachments()->registerRoutes(true);
    test()->actingAs(User::findOrFail(ME));
    $messagesTable = '"'.Wirechat::messageModelTable().'"';
    $statements = [];
    $on = false;
    DB::listen(function ($q) use (&$statements, &$on, $messagesTable) {
        if ($on && str_starts_with($q->sql, 'select') && str_contains($q->sql, $messagesTable)) {
            $statements[] = [$q->sql, $q->bindings];
        }
    });

    $variants = ['current' => WithoutRemovedMessages::class, 'off' => NoScope::class, 'actions only' => ActionsOnlyScope::class,
        'no conversations hop' => NoConversationHopScope::class, 'direct (not equivalent)' => DirectConversationScope::class];
    $only = getenv('BENCH_SITE') ?: null;
    $repeat = (int) (getenv('BENCH_REPEAT') ?: 15);
    $out = [];

    foreach (benchSites() as $site => $run) {
        if ($only && ! str_contains($site, $only)) {
            continue;
        }
        $captured = [];
        foreach ($variants as $name => $scope) {
            useScope($scope);
            $statements = [];
            $on = true;
            $result = $run();
            $on = false;
            if ($result instanceof Livewire\Features\SupportTesting\Testable) {
                $status = (fn () => $this->lastState->getResponse()->getStatusCode())->call($result);
                expect($status)->toBe(200, $site);
            }
            $captured[$name] = $statements;
        }
        $ms = array_fill_keys(array_keys($variants), []);
        // Round robin, so that load changes hit every variant alike. The first round is warm-up.
        foreach (range(0, $repeat) as $round) {
            foreach ($captured as $name => $list) {
                $started = hrtime(true);
                foreach ($list as [$sql, $bindings]) {
                    DB::select($sql, $bindings);
                }
                if ($round) {
                    $ms[$name][] = (hrtime(true) - $started) / 1e6;
                }
            }
        }
        foreach ($ms as $name => $values) {
            sort($values);
            $out[$site][$name] = ['median_ms' => round($values[intdiv(count($values), 2)], 2), 'min_ms' => round($values[0], 2), 'statements' => count($captured[$name])];
        }
        if (getenv('BENCH_PLANS')) {
            foreach ($captured['current'] as $i => [$sql, $bindings]) {
                fwrite(STDERR, "\n--- $site #$i\n$sql\n".json_encode($bindings)."\n");
                foreach (DB::select('explain query plan '.$sql, $bindings) as $row) {
                    fwrite(STDERR, "  [{$row->id}<{$row->parent}] {$row->detail}\n");
                }
            }
        }
        useScope(WithoutRemovedMessages::class);
        fwrite(STDERR, sprintf("%-28s %s\n", $site, implode('  ', array_map(fn ($n, $v) => "$n={$v['median_ms']}/{$v['min_ms']}", array_keys($out[$site]), $out[$site]))));
    }
    file_put_contents(getenv('BENCH_OUT'), json_encode($out, JSON_PRETTY_PRINT));
    expect($out)->not->toBeEmpty();
});
