<?php

/**
 * Audit evidence (Phase 01): dataset profiles on a disposable SQLite file.
 *   : > /path/bench.sqlite   # new empty file
 *   BENCH_PROFILE=XS|SMALL|MEDIUM|LARGE|WIDE|NARROW BENCH_DB=/path/bench.sqlite \
 *   BENCH_OUT=profiles.jsonl vendor/bin/pest tests/Bench/ProfileTest.php
 * The measured user is in min(conversations, 100) private chats; the rest belong
 * to other users. The newest chat of the measured user holds 10% of all messages.
 */

require_once __DIR__.'/ProfileSupport.php';

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;

uses(BenchCase::class);

it('profiles', function () {
    benchBoot();
    $profile = getenv('BENCH_PROFILE') ?: 'XS';
    [$conversations, $messages] = PROFILES[$profile];
    $file = getenv('BENCH_DB');
    expect($file)->not->toBeFalse();

    $started = microtime(true);
    DB::beginTransaction();
    $data = benchSeedProfile($conversations, $messages);
    DB::commit();
    $seedSeconds = round(microtime(true) - $started, 1);
    clearstatcache();
    $me = $data['me'];
    $head = ['profile' => $profile, 'conversations' => $conversations, 'messages' => DB::table('wirechat_messages')->count(),
        'user_conversations' => $data['mine'], 'main_history' => $data['history'], 'db_bytes' => filesize($file), 'seed_seconds' => $seedSeconds,
        'sqlite' => DB::selectOne('select sqlite_version() v')->v, 'journal_mode' => DB::selectOne('PRAGMA journal_mode')->journal_mode];
    benchWrite("profile-{$profile}-dataset", $head);

    $runs = 3;
    $as = fn () => test()->actingAs(User::findOrFail($me->id));
    $ops = [
        'chats.open' => [fn () => null, fn () => Livewire::test(Chats::class)],
        'chat.open.main' => [fn () => null, fn () => Livewire::test(Chat::class, ['conversation' => $data['main']])],
        'chat.open.small' => [fn () => null, fn () => Livewire::test(Chat::class, ['conversation' => $data['small']])],
        'chat.send.main' => [fn () => Livewire::test(Chat::class, ['conversation' => $data['main']])->set('body', 'Bench send'), fn ($t) => $t->call('sendMessage')],
        'unread.total' => [fn () => null, fn () => Wirechat::conversationModelClass()::getTotalUnreadCountFor(auth()->user())],
    ];

    foreach (['no_statistics', 'analyzed'] as $variant) {
        if ($variant === 'analyzed') {
            DB::statement('ANALYZE');
        }
        foreach ($ops as $op => [$prepare, $act]) {
            $samples = [];
            foreach (range(0, $runs) as $run) {
                $as();
                $state = $prepare();
                $sample = benchRun($me, fn () => $act($state));
                if ($run > 0) {
                    $samples[] = $sample;
                }
            }
            benchWrite("profile-{$profile}-{$variant}-{$op}", ['profile' => $profile, 'variant' => $variant, 'op' => $op] + benchSummary($samples));
        }
    }
});
