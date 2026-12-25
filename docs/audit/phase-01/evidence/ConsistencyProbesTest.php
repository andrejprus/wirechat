<?php

/**
 * Audit evidence (Phase 01): consistency probes. Each test records an observed
 * behaviour in probes.json; a passing test means the probe ran, not that the
 * behaviour is correct.
 *   AUDIT_OUT=<dir> vendor/bin/pest tests/Audit/ConsistencyProbesTest.php
 */

require_once __DIR__.'/QueryAuditCase.php';

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteConversationJob;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Tests\TestCase;

function probe(string $name, array $observed): void
{
    $out = getenv('AUDIT_OUT').'/probes.json';
    $all = is_file($out) ? json_decode(file_get_contents($out), true) : [];
    $all[$name] = $observed;
    file_put_contents($out, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    expect($observed)->not->toBeEmpty();
}

beforeEach(function () {
    Storage::fake(Wirechat::storage()->disk());
    testPanelProvider()->attachments()->groups()->deleteChatAction()->clearChatAction()->deleteMessageActions();
    Queue::fake();
});

function pair(): array
{
    Carbon::setTestNow('2026-01-01 10:00:00');
    $a = au('Probe A');
    $b = au('Probe B');
    auth()->login($a);
    $c = $a->createConversationWith($b);

    return [$a, $b, $c, $c->participant($a), $c->participant($b)];
}

function visibleBodies($conversation): array
{
    return $conversation->messages()->orderBy('id')->get()->map->body->all();
}

uses(QueryAuditCase::class);

it('clear after delete', function () {
    [$a, $b, $c, $pa, $pb] = pair();
    Carbon::setTestNow('2026-01-01 10:01:00');
    amsg($c, $pb->id, now(), ['body' => 'before-delete']);
    Carbon::setTestNow('2026-01-01 10:02:00');
    $c->deleteFor($a);
    Carbon::setTestNow('2026-01-01 10:03:00');
    amsg($c, $pb->id, now(), ['body' => 'after-delete']);
    $c->touch();
    $afterDelete = visibleBodies($c);
    Carbon::setTestNow('2026-01-01 10:04:00');
    $c->clearFor($a);
    $afterClear = visibleBodies($c);
    $p = $c->participant($a)->fresh();
    probe('clear_after_delete', ['visible_after_delete_and_new_message' => $afterDelete, 'visible_after_later_clear' => $afterClear,
        'conversation_deleted_at_still_set' => $p->conversation_deleted_at !== null, 'unread_count_after_clear' => $c->getUnreadCountFor($a), 'total_unread_after_clear' => $a->getUnreadCount()]);

    // The same through the Livewire actions (open resets an expired deletion marker).
    Carbon::setTestNow('2026-01-01 10:05:00');
    test()->actingAs(User::findOrFail($a->id));
    Livewire::test(Chat::class, ['conversation' => $c->id]);
    probe('clear_after_delete_then_reopen', ['deleted_at_after_open' => $c->participant($a)->fresh()->conversation_deleted_at?->toTimeString(), 'visible' => visibleBodies($c)]);
});

it('same second read boundary', function () {
    [$a, $b, $c, $pa, $pb] = pair();
    Carbon::setTestNow('2026-01-01 10:01:00.100000');
    $c->markAsRead($a);
    Carbon::setTestNow('2026-01-01 10:01:00.900000');
    amsg($c, $pb->id, now(), ['body' => 'same-second']);
    $c->touch();
    probe('same_second_unread', ['unread_count_for' => $c->fresh()->getUnreadCountFor($a), 'total' => $a->getUnreadCount(), 'readBy' => $c->fresh()->readBy($a)]);
});

it('same second clear boundary', function () {
    [$a, $b, $c, $pa, $pb] = pair();
    Carbon::setTestNow('2026-01-01 10:01:00.100000');
    $c->clearFor($a);
    Carbon::setTestNow('2026-01-01 10:01:00.900000');
    amsg($c, $pb->id, now(), ['body' => 'same-second']);
    probe('same_second_clear', ['visible' => visibleBodies($c)]);
});

it('orphans after conversation delete', function () {
    [$a, $b, $c, $pa, $pb] = pair();
    $m = amsg($c, $pb->id, now(), ['body' => 'x']);
    $m->deleteFor($a);
    auth()->logout();
    $c->delete();
    $group = null;
    auth()->login($a);
    $group = $a->createGroup('Orphan');
    $gm = $group->addParticipant($b);
    $gm->removeByAdmin($a);
    auth()->logout();
    (new DeleteConversationJob($group, 'test'))->handle();
    probe('orphans_after_delete', ['foreign_keys' => (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys,
        'conversations' => DB::table('wirechat_conversations')->count(), 'messages' => DB::table('wirechat_messages')->count(),
        'participants' => DB::table('wirechat_participants')->count(), 'groups' => DB::table('wirechat_groups')->count(),
        'actions' => DB::table('wirechat_actions')->count(),
        'action_types' => DB::table('wirechat_actions')->pluck('type')->all()]);
});

it('api createGroup atomicity', function () {
    Carbon::setTestNow('2026-01-01 10:00:00');
    $a = au('Probe A');
    auth()->login($a);
    Wirechat::participantModelClass()::creating(fn () => throw new RuntimeException('injected'));
    $error = null;
    try {
        $a->createGroup('Half');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
    probe('create_group_not_atomic', ['error' => $error, 'conversations' => DB::table('wirechat_conversations')->count(),
        'groups' => DB::table('wirechat_groups')->count(), 'participants' => DB::table('wirechat_participants')->count()]);
});

it('deleted peer user', function () {
    [$a, $b, $c, $pa, $pb] = pair();
    amsg($c, $pb->id, now(), ['body' => 'x']);
    $c->touch();
    DB::table('users')->where('id', $b->id)->delete();
    test()->actingAs(User::findOrFail($a->id));
    $result = [];
    foreach (['chats' => fn () => Livewire::test(Chats::class), 'chat' => fn () => Livewire::test(Chat::class, ['conversation' => $c->id])] as $k => $f) {
        try {
            $f();
            $result[$k] = 'rendered';
        } catch (Throwable $e) {
            $result[$k] = get_class($e).': '.substr($e->getMessage(), 0, 160);
        }
    }
    probe('deleted_peer_user', $result + ['participant_rows_left' => DB::table('wirechat_participants')->count()]);
});

it('search shapes', function () {
    [$a, $b, $c] = pair();
    amsg($c, $c->participant($b)->id, now(), ['body' => 'x']);
    test()->actingAs(User::findOrFail($a->id));
    Rec::boot();
    $component = Livewire::test(Chats::class);
    $r = Rec::run(fn () => $component->set('search', 'Probe'), explain: false);
    $names = [];
    foreach (['PROBE b', 'probe%', 'zzz'] as $needle) {
        $names[$needle] = testPanelProvider()->searchUsers($needle)->collection->count();
    }
    probe('search_shapes', ['shapes' => $r['shapes'], 'queries' => $r['queries'], 'demo_panel_hits' => $names]);
});

it('default connection fk setting of the test suite', function () {
    probe('suite_foreign_keys', ['suite_default' => (function () {
        config()->set('database.connections.probe', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);

        return (int) DB::connection('probe')->selectOne('PRAGMA foreign_keys')->foreign_keys;
    })()]);
});
