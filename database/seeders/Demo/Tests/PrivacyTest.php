<?php

declare(strict_types=1);

use Database\Seeders\Demo\Accounts;
use Database\Seeders\Demo\Correspondence;
use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\Tests\DemoTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\LastSeenVisibility;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Presence as PresenceRow;
use Wirechat\Wirechat\Models\PresenceException;
use Wirechat\Wirechat\Services\Presence;

uses(DemoTestCase::class);

it('requires the current privacy schema before adding any demo records', function () {
    Schema::rename(Wirechat::formatTableName('presences'), 'missing_presence_migration');
    expect(fn () => (new DemoRunner)->run('seed', $this->micro()))
        ->toThrow(InvalidArgumentException::class, 'migrate')
        ->and(DB::table('demo_datasets')->count())->toBe(0)
        ->and(DB::table('users')->count())->toBe(0);
});

it('localizes private requests, responses and departures even with a non-default language', function () {
    $spec = Dataset::from(['profile' => 'small']);
    foreach (array_keys(Dataset::LANGUAGES) as $language) {
        $topics = [];
        foreach (range(1, 10) as $topic) {
            [$texts, $answer] = Correspondence::introduction($spec, 'private/11', $language, $topic);
            expect($texts)->toHaveCount(3)->and($answer)->not->toBeEmpty();
            $topics[] = $answer;
        }
        expect(array_unique($topics))->toHaveCount(10);
    }

    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['locales' => 'lt=100', 'users' => 12, 'private' => 12, 'groups' => 3, 'messages' => 360]));
    $m = $this->manifest();
    expect($m->records('message')->distinct()->pluck('language')->all())->toBe(['lt'])
        ->and($m->records('message')->where('fixture', 'like', '%/departure/%')->exists())->toBeTrue();
    $messages = $m->joined('message')->where('ownership.fixture', 'like', 'private/11/introduction/%')
        ->select('item.*')->orderBy('item.id')->get();
    expect($messages)->toHaveCount(2)
        ->and($messages[0]->participant_id)->not->toBe($messages[1]->participant_id)
        ->and($messages[0]->created_at)->toBeLessThan($messages[1]->created_at)
        ->and($messages[0]->conversation_id)->toBe($messages[1]->conversation_id);
    $this->artisan('wirechat:demo:verify')->assertSuccessful();
});

it('sets real last-seen privacy rules without online clients or fabricated activity', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['users' => 8]));
    $m = $this->manifest();
    $users = Accounts::load($m);
    $service = app(Presence::class);
    expect(PresenceRow::count())->toBe(8)
        ->and(PresenceRow::whereNotNull('leases')->orWhereNotNull('last_seen_at')->orWhereNotNull('online_until')->count())->toBe(0)
        ->and($service->visibility($users[1]))->toBe(LastSeenVisibility::EVERYBODY)
        ->and($service->visibility($users[2]))->toBe(LastSeenVisibility::NOBODY)
        ->and($service->visibility($users[3]))->toBe(LastSeenVisibility::CONTACTS)
        ->and($service->allows($users[2], $users[1]))->toBeFalse()
        ->and($service->allows($users[4], $users[1]))->toBeFalse()
        ->and($service->allows($users[4], $users[3]))->toBeTrue()
        ->and($service->allows($users[6], $users[1]))->toBeTrue()
        ->and($service->allows($users[6], $users[3]))->toBeFalse()
        ->and($m->records('presence_exception')->count())->toBe(PresenceException::count());
    Queue::assertNothingPushed();

    $tab = bin2hex(random_bytes(16));
    $service->beat($users[1], $tab);
    expect($service->rowFor($users[1])->isOnline())->toBeTrue();
    $runner->run('seed');
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'online');
    $service->beat($users[1], $tab, false);
    $runner->run('cleanup');
    expect(PresenceRow::count())->toBe(0)->and(PresenceException::count())->toBe(0);
});

it('protects preferences and new exceptions added manually after seeding', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $users = Accounts::load($this->manifest());
    $service = app(Presence::class);
    $service->setException($users[1], $users[3], false);
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'presence_exception');
    $service->removeException($users[1], $service->exceptions($users[1])->sole()->id);
    $service->setVisibility($users[1], LastSeenVisibility::NOBODY);
    expect(fn () => $runner->run('seed', ['refresh' => true]))->toThrow(InvalidArgumentException::class, 'Changed presence')
        ->and($service->visibility($users[1]))->toBe(LastSeenVisibility::NOBODY);
});

it('creates no presence settings on a panel that has opted out', function () {
    Wirechat::getPanel('test')->presence(false);
    (new DemoRunner)->run('seed', $this->micro());
    expect(PresenceRow::count())->toBe(0)->and(PresenceException::count())->toBe(0);
    $this->artisan('wirechat:demo:verify')->assertSuccessful();
});
