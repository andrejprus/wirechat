<?php

declare(strict_types=1);

use App\Http\Middleware\DemoCapacity;
use App\Livewire\Account\Profile;
use App\Models\User;
use App\Moderation\RecipientLocale;
use App\Services\Account\DemoHistory;
use App\Services\Account\ProfilePhoto;
use Database\Seeders\ChatHistorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Demo\Accounts;
use Database\Seeders\Demo\Dataset;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\Directory;
use Database\Seeders\Demo\Episodes;
use Database\Seeders\Demo\HistoryChecks;
use Database\Seeders\Demo\Manifest;
use Database\Seeders\Demo\Reports;
use Database\Seeders\Demo\SocialGraph;
use Database\Seeders\Demo\Statistics;
use Database\Seeders\Demo\Tests\DemoTestCase;
use Database\Seeders\Demo\Timeline;
use Database\Seeders\WirechatDemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\DeleteExpiredMessagesJob;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Support\LiveUpdates;

uses(DemoTestCase::class);

it('plans all four profiles deterministically without writing data', function () {
    foreach ([
        'small' => [20, 3, 30, 1000], 'standard' => [100, 10, 250, 27000],
        'large' => [500, 30, 2000, 150000], 'stress' => [2000, 100, 10000, 1000000],
    ] as $profile => [$users, $groups, $pairs, $messages]) {
        $s = Dataset::from(['profile' => $profile, 'reference' => '2025-11-01']);
        $directory = new Directory($s);
        $directory->validate(null);
        $graph = new SocialGraph($directory);
        $initial = $graph->introductions();
        $counts = (new Timeline($s))->counts($initial);
        expect(count(array_unique(array_column($directory->people, 'email'))))->toBe($users)
            ->and(count(array_unique(array_column($directory->people, 'username'))))->toBe($users)
            ->and($graph->groups)->toHaveCount($groups)->and($graph->pairs)->toHaveCount($pairs)
            ->and(array_sum($counts) + $initial)->toBe($messages)
            ->and(Dataset::from([], $s->jsonSerialize())->jsonSerialize())->toBe($s->jsonSerialize());
        if ($profile === 'standard') {
            expect((new SocialGraph(new Directory($s)))->pairs)->toBe($graph->pairs)
                ->and($directory->people[1]['email'])->toBe('andrey.volkov@example.test')
                ->and($directory->people[20]['name'])->toBe('Michał Kowalski')
                ->and($counts['private/1'])->toBeGreaterThanOrEqual(2000)
                ->and($counts['group/1'])->toBeGreaterThanOrEqual(2500);
        }
    }
    expect(DB::table('demo_datasets')->count())->toBe(0);
});

it('gives each standard notebook varied interests and no repeated personal notes', function () {
    $spec = Dataset::from(['reference' => '2025-11-01']);
    $people = new Directory($spec);
    $graph = new SocialGraph($people);
    $counts = (new Timeline($spec))->counts($graph->introductions());
    $generator = new Episodes($graph, []);
    $books = $topics = $bodies = [];
    foreach (range(1, $spec->saved) as $person) {
        $books["self/{$person}"] = ['members' => [$person => true], 'topic' => $people->topics($person)[0]];
    }
    foreach ($generator->batches($books, $counts) as $page) {
        foreach ($page as $plan) {
            $key = $plan['key'];
            foreach ($generator->script($plan, $books[$key]) as $line) {
                $topics[$key][$line['topic']] = true;
                if ($line['body'] !== null) {
                    $bodies[$key][] = $line['body'];
                }
            }
        }
    }
    foreach ($books as $key => $book) {
        expect(array_unique($bodies[$key]))->toHaveCount(count($bodies[$key]))
            ->and(array_keys($topics[$key]))->toContain($book['topic'])
            ->and(count($topics[$key]))->toBeGreaterThan(1);
    }
});

it('rejects invalid configurations and unsupported environments before seeding', function () {
    foreach ([
        ['profile' => 'release'], ['users' => 3], ['groups' => 0], ['private' => 7], ['messages' => 1],
        ['days' => 0], ['reference' => '2025-02-29'], ['reference' => '2999-05-01'], ['locales' => 'ru=99'],
        ['locales' => 'ru=50,ru=50'], ['seed' => -1], ['batch' => 2], ['reactions' => 101], ['read' => -1],
        ['replies' => 105], ['dataset' => '../x'], ['refresh' => true, 'resume' => true],
    ] as $change) {
        expect(fn () => Dataset::from($this->micro($change)))->toThrow(InvalidArgumentException::class);
    }
    $environment = app()['env'];
    try {
        app()['env'] = 'production';
        $this->artisan('wirechat:demo', ['--dry-run' => true])->assertFailed();
        expect(fn () => (new WirechatDemoSeeder)->run(new DemoRunner))->toThrow(RuntimeException::class, 'only in local');
        expect(fn () => (new DemoRunner)->run('cleanup', ['force' => true]))->toThrow(InvalidArgumentException::class);
    } finally {
        app()['env'] = $environment;
    }
    expect(User::count())->toBe(0)->and(DB::table('demo_datasets')->count())->toBe(0);
});

it('previews without writes and refuses privileged and pre-existing identities', function () {
    $files = File::allFiles($this->root);
    $this->artisan('wirechat:demo', ['--profile' => 'small', '--dry-run' => true])->assertSuccessful();
    expect(File::allFiles($this->root))->toBe($files)->and(User::count())->toBe(0);
    $runner = new DemoRunner;
    config(['admin.emails' => ['andrey.volkov@example.test']]);
    expect(fn () => $runner->run('seed', $this->micro()))->toThrow(InvalidArgumentException::class, 'ADMIN_EMAILS');
    config(['admin.emails' => []]);
    $original = User::create(['name' => 'Local user', 'email' => 'ANDREY.VOLKOV@example.test', 'password' => bin2hex(random_bytes(16))]);
    expect(fn () => $runner->run('seed', $this->micro()))->toThrow(InvalidArgumentException::class, 'already belongs')
        ->and($original->fresh()->name)->toBe('Local user')->and(DB::table('demo_datasets')->count())->toBe(0);
});

it('uses the real console, encrypted storage and compact settings and can remove only its own records', function () {
    $sam = User::create(['name' => 'Sam Stranger', 'email' => 'sam@example.test', 'password' => bin2hex(random_bytes(16))]);
    $events = DB::connection()->getEventDispatcher();
    $notifications = app(LiveUpdates::class);
    $before = Wirechat::getPanel('test')->getMaxGroupMembers();
    $args = ['--profiling' => true];
    foreach ($this->micro() as $key => $value) {
        $args['--'.$key] = $value;
    }
    $code = Artisan::call('wirechat:demo', $args);
    $this->assertSame(0, $code, Artisan::output());
    $m = $this->manifest();
    $users = Accounts::load($m);
    $stats = Statistics::collect($m);
    $password = Accounts::password($m);
    $reports = (new Reports($m))->path();
    expect($stats['records']['user'])->toBe(4)
        ->and($stats['records']['profile'])->toBe(4)
        ->and($stats['messages']['total'])->toBe(130)
        ->and($stats['records']['setting'])->toBe(3)
        ->and($m->rows('participant')->where('participantable_id', $sam->id)->exists())->toBeFalse()
        ->and($users[1]->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check($password, $users[1]->getAuthPassword()))->toBeTrue()
        ->and($users[2]->profile->occupation)->toBe('Interior Designer')
        ->and($users[2]->toArray())->not->toHaveKeys(['profile', 'email', 'avatar_url'])
        ->and(DB::connection()->getEventDispatcher())->toBe($events)
        ->and(app(LiveUpdates::class))->toBe($notifications)
        ->and(Wirechat::getPanel('test')->getMaxGroupMembers())->toBe($before);
    foreach (Reports::NAMES as $name) {
        expect(file_get_contents($reports.'/'.$name))->not->toContain($password);
    }
    $validation = json_decode(file_get_contents($reports.'/validation.json'), true, flags: JSON_THROW_ON_ERROR);
    expect($validation['content']['encrypted'])->toBe(130)->and($validation['valid'])->toBeTrue();
    $this->artisan('wirechat:demo:accounts')->assertSuccessful();
    $this->artisan('wirechat:demo:verify')->assertSuccessful();
    $this->artisan('wirechat:demo:stats')->assertSuccessful();
    $this->artisan('wirechat:demo:cleanup', ['--dry-run' => true])->assertSuccessful();
    expect($users[1]->fresh())->not->toBeNull();
    $this->artisan('wirechat:demo:cleanup')->assertSuccessful();
    expect(User::count())->toBe(1)->and($sam->fresh()->email)->toBe('sam@example.test')
        ->and(File::allFiles($this->root))->toBeEmpty()
        ->and(DB::select('PRAGMA foreign_key_check'))->toBeEmpty();
    Mail::assertNothingSent();
    Notification::assertNothingSent();
    Queue::assertNothingPushed();
});

it('rolls back a failed batch, restores the clocks and resumes without changing committed identities', function () {
    $clock = now()->startOfMinute()->toImmutable();
    $this->travelTo($clock);
    $events = Message::getEventDispatcher();
    $handler = app(LiveUpdates::class);
    $i = 0;
    Message::creating(function () use (&$i): void {
        if (++$i === 34) {
            throw new RuntimeException('fixture interruption');
        }
    });
    $runner = new DemoRunner;
    $spec = $this->micro(['batch' => 16]);
    expect(fn () => $runner->run('seed', $spec))->toThrow(RuntimeException::class, 'fixture interruption');
    $m = $this->manifest();
    $count = $m->records('message')->count();
    expect($count)->toBeGreaterThan(0)->toBeLessThan(34)
        ->and($m->rows('message')->count())->toBe($count)
        ->and(now()->equalTo($clock))->toBeTrue()
        ->and(Message::getEventDispatcher())->toBe($events)->and(app(LiveUpdates::class))->toBe($handler);
    $original = $m->records('user')->pluck('record_id', 'fixture')->all();
    $sent = $m->records('message')->pluck('digest', 'fixture')->all();
    $runner->run('seed', ['resume' => true]);
    $runner->run('seed');
    expect($m->records('user')->pluck('record_id', 'fixture')->all())->toBe($original)
        ->and($m->records('message')->count())->toBe(130)
        ->and(array_diff_assoc($sent, $m->records('message')->pluck('digest', 'fixture')->all()))->toBeEmpty()
        ->and(now()->equalTo($clock))->toBeTrue()
        ->and(fn () => $runner->run('seed', ['seed' => 9876]))->toThrow(InvalidArgumentException::class, 'specification');
    $this->travelBack();
});

it('refreshes only the named dataset with equivalent logical results and different secure tokens', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $run = $this->manifest();
    $timeline = static fn ($m) => $m->joined('message')->where('item.type', 'text')
        ->orderBy('ownership.fixture')->get(['ownership.fixture', 'item.created_at', 'item.type'])->toJson();
    $initial = $timeline($run);
    $old = $run->rows('invite')->pluck('token')->all();
    $password = Accounts::password($run);
    $report = (new Reports($run))->path();
    $runner->run('seed', $this->micro(['dataset' => 'other', 'seed' => 2027]));
    $other = $this->manifest('other');
    $identities = $other->records('user')->pluck('record_id')->all();
    expect($timeline($other))->not->toBe($initial);
    $runner->run('seed', ['refresh' => true]);
    $current = $this->manifest();
    expect($current->instance)->not->toBe($run->instance)
        ->and($timeline($current))->toBe($initial)
        ->and(array_intersect($old, $current->rows('invite')->pluck('token')->all()))->toBeEmpty()
        ->and(Accounts::password($current))->not->toBe($password)
        ->and(File::allFiles($report))->toBeEmpty()
        ->and($other->records('user')->pluck('record_id')->all())->toBe($identities)
        ->and(User::count())->toBe(8);
    $runner->run('cleanup');
    $runner->run('verify', ['dataset' => 'other']);
    expect(User::count())->toBe(4);
});

it('refuses removal or refresh after a user posts to a demo conversation', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $id = $m->records('conversation')->where('fixture', 'private/1')->value('record_id');
    $author = $m->rows('participant')->where('conversation_id', $id)->value('id');
    $manual = Message::create(['conversation_id' => $id, 'participant_id' => $author, 'body' => 'Загляну на встречу со своим макетом.']);
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'Unowned message')
        ->and(fn () => $runner->run('seed', ['refresh' => true]))->toThrow(InvalidArgumentException::class, 'Unowned message')
        ->and($manual->fresh()->body)->toBe($manual->body)
        ->and($m->records('message')->count())->toBe(130);
});

it('identifies changed fixtures and preserves edited data', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $id = $m->records('user')->where('fixture', 'person/1')->value('record_id');
    DB::table('users')->where('id', $id)->update(['name' => 'Изменено вручную']);
    foreach (['verify', 'cleanup', 'seed'] as $action) {
        expect(fn () => $runner->run($action))->toThrow(InvalidArgumentException::class, "user #{$id} at person/1");
    }
    expect(User::findOrFail($id)->name)->toBe('Изменено вручную');
});

it('stores real authorized photographs, repairs missing originals and refuses changed or shared files', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['without-media' => false]));
    $m = $this->manifest();
    [$a, $b] = array_values(Accounts::load($m));
    $path = ProfilePhoto::path($a);
    $url = $a->wirechat_avatar_url;
    $disk = Storage::disk('local');
    $photo = $disk->get($path);
    expect(array_slice(getimagesizefromstring($photo), 0, 3))->toBe([512, 512, IMAGETYPE_JPEG])
        ->and($m->files()->where('fixture', 'like', 'portrait/%')->distinct()->count('sha256'))->toBe(4)
        ->and($m->files()->where('fixture', 'like', 'cover/%')->count())->toBe(1)
        ->and(Statistics::collect($m)['media']['pictures'])->toBeGreaterThan(0);
    $this->get($url)->assertRedirect();
    $this->actingAs($b)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get('/profile-photos/'.$a->id.'/'.str_repeat('a', 40).'.jpg')->assertNotFound();
    auth()->guard()->forgetUser();
    $disk->delete($path);
    expect(fn () => $runner->run('verify'))->toThrow(InvalidArgumentException::class, 'portrait/1');
    $this->artisan('wirechat:demo:stats')->assertFailed()->expectsOutputToContain('portrait/1');
    $runner->run('seed');
    expect($disk->get($path))->toBe($photo);
    $outside = User::create(['name' => 'User outside the fixture', 'email' => 'outside@example.test', 'password' => bin2hex(random_bytes(16))]);
    $outside->forceFill(['avatar_url' => $path])->save();
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'still uses');
    $outside->forceFill(['avatar_url' => null])->save();
    $disk->put($path, 'manual file');
    expect(fn () => $runner->run('verify'))->toThrow(InvalidArgumentException::class, 'portrait/1')
        ->and(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'portrait/1')
        ->and($disk->get($path))->toBe('manual file');
});

it('supports username search, optional profile editing, private fields and account ownership', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $users = Accounts::load($this->manifest());
    $a = $users[1];
    $b = $users[2];
    $panel = Wirechat::getPanel('test');
    $search = $panel->searchUsers('@elena.sokolova')->resolve();
    expect($search)->toHaveCount(1)->and($search[0]['id'])->toBe($b->id)
        ->and(json_encode($search))->not->toContain('@example.test', 'avatar_url":"/profile-photos/');
    $form = Livewire::actingAs($a)->test(Profile::class)->assertSet('details.username', 'andrey.volkov');
    $form->set('details.username', 'elena.sokolova')->call('save')->assertHasErrors('details.username');
    $form->set('details.username', 'andrey.volkov')->set('details.timezone', 'Some/Zone')->call('save')->assertHasErrors('details.timezone');
    $form->set('details.timezone', 'Europe/Vilnius')->set('details.city', 'Kaunas')->call('save')->assertHasNoErrors();
    expect($a->profile()->value('city'))->toBe('Kaunas')->and($b->profile()->value('city'))->toBe('Vilnius');
    $form = Livewire::actingAs($a)->test(Profile::class);
    $this->actingAs($b);
    $form->call('save')->assertForbidden();
});

it('persists SMALL with real membership histories, invitations, links, reactions, timers and media', function () {
    $runner = new DemoRunner;
    $runner->run('seed', ['profile' => 'small', 'batch' => 80]);
    $m = $this->manifest();
    $users = Accounts::load($m);
    $counts = Statistics::collect($m);
    $chat = fn (string $fixture) => $m->models['conversation']->newQuery()->findOrFail(
        $m->records('conversation')->where('fixture', $fixture)->value('record_id')
    );
    expect($counts['records']['user'])->toBe(20)
        ->and($counts['groups']['group/2']['owner'])->toBe('Андрей Волков')
        ->and($counts['groups']['group/2']['admins'])->toEqualCanonicalizing(['Tomas Kazlauskas', 'Алексей Смирнов', 'Mantas Jankauskas'])
        ->and($counts['conversations']['ordinary_private'])->toBe(30)
        ->and($counts['conversations']['self'])->toBe(3)
        ->and($counts['messages']['total'])->toBe(1000)
        ->and($counts['messages']['edits'])->toBeGreaterThan(0)
        ->and($counts['messages']['replies'])->toBeGreaterThan(60)
        ->and($counts['messages']['reactions'])->toBeGreaterThan(100)
        ->and($counts['messages']['deleted'])->toBe(1)
        ->and($counts['messages']['types']['link'])->toBeGreaterThan(0)
        ->and($counts['messages']['kept'])->toBeGreaterThan(0)
        ->and($counts['invitations'])->toMatchArray(['primary_links' => 3, 'revoked' => 3, 'expired' => 3, 'exhausted' => 3])
        ->and($counts['media']['portraits'])->toBe(20)
        ->and($counts['media']['covers'])->toBe(3)
        ->and($counts['media']['pictures'])->toBeGreaterThan(5)
        ->and($counts['media']['videos'])->toBeGreaterThan(0)
        ->and($counts['media']['documents'])->toBeGreaterThan(0)
        ->and($counts['message_requests']['pending'])->toBeGreaterThan(0)
        ->and($counts['message_requests']['dismissed'])->toBeGreaterThan(0)
        ->and($counts['message_requests']['accepted_transitions'])->toBeGreaterThan(0)
        ->and($counts['join_requests']['pending'])->toBeGreaterThan(0)
        ->and($counts['join_requests']['accepted'])->toBeGreaterThan(0)
        ->and($counts['join_requests']['dismissed'])->toBeGreaterThan(0);
    $visibility = json_decode($m->checkpoints()->where('step', 'visibility')->value('result'), true, flags: JSON_THROW_ON_ERROR);
    $group = $chat('group/2');
    expect($group->group->requiresInviteApproval())->toBeTrue()
        ->and($group->group->allowsMembersToInviteOthersViaLink())->toBeFalse()
        ->and($group->participant($users[1])->role->value)->toBe('owner')
        ->and($group->participant($users[5])->role->value)->toBe('admin')
        ->and($group->group->coverImageUrl())->not->toBeEmpty()
        ->and($chat('self/1')->participants()->count())->toBe(1)
        ->and($chat('private/1')->participants()->count())->toBe(2)
        ->and($chat('private/3')->disappearing_duration)->toBe(3600)
        ->and($chat('private/4')->disappearing_duration)->toBe(86400)
        ->and($chat('private/5')->disappearing_duration)->toBe(604800)
        ->and($chat('private/10')->hasDisappearingTurnedOn())->toBeFalse()
        ->and($counts['moderation']['group/1'])->toHaveKeys(['exit', 'removed', 'banned', 'ban_lifted_and_rejoined'])
        ->and($visibility)->toHaveKeys(['clear', 'hidden', 'reopened', 'deleted_for_me', 'deleted_parent']);
    $quote = Message::where('reply_id', $visibility['deleted_parent'])->firstOrFail();
    expect($quote->parent->trashed())->toBeTrue();
    $peers = $chat('private/1');
    $this->actingAs($users[1]);
    expect($peers->getUnreadCountFor($users[1]))->toBe(3);
    $peers->markAsRead($users[1]);
    expect($peers->getUnreadCountFor($users[1]))->toBe(0);
    $runner->run('verify');
    expect(auth()->user())->toBe($users[1]);
    auth()->guard()->forgetUser();
    $runner->run('cleanup');
    expect(DB::select('PRAGMA foreign_key_check'))->toBeEmpty();
});

it('can generate without delivery, optional assets, moderation, reactions or replies', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['reactions' => 0, 'replies' => 0, 'without-moderation' => true, 'read' => 100]));
    $m = $this->manifest();
    $stats = Statistics::collect($m);
    expect($stats['records']['reaction'])->toBe(0)->and($stats['messages']['replies'])->toBe(0)
        ->and($stats['moderation'])->toBeEmpty()->and($stats['media']['bytes'])->toBe(0)
        ->and($m->rows('user')->whereNotNull('avatar_url')->exists())->toBeFalse();
    $runner->run('cleanup');
    expect(DB::table('demo_datasets')->count())->toBe(0);
});

it('refuses to infer ownership of manual files and concurrent processes', function () {
    $runner = new DemoRunner;
    $lock = fopen(sys_get_temp_dir().'/wirechat-demo-'.hash('sha256', ':memory:'.getmypid()).'.lock', 'c');
    try {
        expect(flock($lock, LOCK_EX | LOCK_NB))->toBeTrue()
            ->and(fn () => $runner->run('seed', $this->micro()))->toThrow(InvalidArgumentException::class, 'Another demo command');
    } finally {
        fclose($lock);
    }
    Storage::disk('local')->put('wirechat-demo/notes.txt', 'manually added');
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    Storage::disk('local')->put($m->directory().'/also-private.txt', 'not in demo_files');
    $runner->run('cleanup');
    expect(Storage::disk('local')->get('wirechat-demo/notes.txt'))->toBe('manually added')
        ->and(Storage::disk('local')->get($m->directory().'/also-private.txt'))->toBe('not in demo_files');
});

it('reconstructs missing reports and owned leaf rows without touching valid records', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['without-media' => false, 'batch' => 24]));
    $m = $this->manifest();
    $directory = (new Reports($m))->path();
    $same = $m->records('message')->orderBy('fixture')->pluck('record_id', 'fixture')->all();
    $valid = $m->rows('message')->orderBy('id')->first();
    $leaf = $m->joined('message')->where('fixture', 'like', 'story/%')
        ->whereNotIn('item.id', $m->rows('message')->whereNotNull('reply_id')->select('reply_id'))
        ->whereNull('item.deleted_at')->whereNotNull('item.body')->orderByDesc('item.id')->first(['item.id', 'fixture']);
    expect($leaf)->not->toBeNull();
    $body = Message::findOrFail($leaf->id)->body;
    $stats = Statistics::collect($m);
    $m->rows('reaction')->where('id', $m->rows('reaction')->min('id'))->delete();
    $m->rows('message')->where('id', $leaf->id)->delete();
    $m->rows('profile')->where('user_id', $m->rows('user')->min('id'))->delete();
    $m->rows('setting')->where('id', $m->rows('setting')->min('id'))->delete();
    $attachment = $m->records('attachment')->where('fixture', 'like', 'story/%')->value('record_id');
    expect($attachment)->not->toBeNull();
    $m->rows('attachment')->where('id', $attachment)->delete();
    unlink($directory.'/accounts.csv');
    $this->artisan('wirechat:demo:verify')->assertFailed();
    $runner->run('seed', ['dry-run' => true]);
    expect(file_exists($directory.'/accounts.csv'))->toBeFalse()
        ->and(Message::find($leaf->id))->toBeNull();
    $runner->run('seed');
    $runner->run('verify');
    expect($m->records('message')->orderBy('fixture')->pluck('record_id', 'fixture')->all())->toBe($same)
        ->and((array) $m->rows('message')->where('id', $valid->id)->first())->toBe((array) $valid)
        ->and(Message::findOrFail($leaf->id)->body)->toBe($body)
        ->and(Statistics::collect($m)['records'])->toBe($stats['records'])
        ->and(file_get_contents($directory.'/accounts.csv'))->toContain('andrey.volkov@example.test')
        ->and(DB::select('PRAGMA foreign_key_check'))->toBeEmpty();
    $this->artisan('wirechat:demo:cleanup')->assertSuccessful();
});

it('does not silently replace a lost invitation token', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $invite = $m->rows('invite')->whereNotIn('id', $m->rows('join_request')->whereNotNull('invite_id')->select('invite_id'))->value('id');
    expect($invite)->not->toBeNull();
    $m->rows('invite')->where('id', $invite)->delete();
    expect(fn () => $runner->run('seed'))->toThrow(InvalidArgumentException::class, 'Missing invite #'.$invite)
        ->and($m->rows('invite')->where('id', $invite)->exists())->toBeFalse();
    $runner->run('cleanup');
});

it('keeps Sam independent on legacy seeding, demo generation and subsequent welcome events', function () {
    config(['demo.with_database_seeder' => false]);
    $this->seed(DatabaseSeeder::class);
    $sam = User::where('email', 'sam@example.test')->firstOrFail();
    $existing = User::orderBy('id')->pluck('password', 'email')->all();
    expect($existing)->toHaveCount(5)
        ->and($sam->conversations()->count())->toBe(0)
        ->and(DB::table('demo_datasets')->exists())->toBeFalse();
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $main = Accounts::load($m)[1];
    app(DemoHistory::class)->welcome($main);
    app(DemoHistory::class)->welcome($sam);
    $this->seed(ChatHistorySeeder::class);
    // The host seeder must opt in explicitly. A missing directory makes the
    // invocation observable without creating a second full set of users.
    $directory = (new Reports($m))->path().'/accounts.csv';
    unlink($directory);
    $this->seed(DatabaseSeeder::class);
    expect(file_exists($directory))->toBeFalse();
    config(['demo.with_database_seeder' => true]);
    $this->seed(DatabaseSeeder::class);
    expect(file_get_contents($directory))->toContain($main->email)
        ->and($m->rows('user')->count())->toBe(4)
        ->and($m->rows('message')->count())->toBe(130);
    $runner->run('verify');
    expect($sam->conversations()->count())->toBe(0)
        ->and($m->rows('participant')->whereIn('participantable_id', User::whereIn('email', array_keys($existing))->select('id'))->count())->toBe(0)
        ->and($main->conversations()->whereNotIn($m->table('conversation').'.id', $m->ids('conversation'))->count())->toBe(0);
    $runner->run('cleanup');
    expect(User::orderBy('id')->pluck('password', 'email')->all())->toBe($existing)
        ->and($sam->conversations()->count())->toBe(0);
});

it('prepares an approved offline portrait collection and rejects near duplicates and sidecar replacement', function () {
    $directory = $this->root.'/assets/Portraits';
    mkdir($directory, 0700, true);
    $make = static function (int $number, int $tone, int $quality = 90) use ($directory): void {
        $image = imagecreatetruecolor(400, 300);
        imagefill($image, 0, 0, $tone * 0x010101);
        imagefilledellipse($image, 196, 146, 115, 124, 0xB34968);
        imagejpeg($image, $directory.'/'.sprintf('%03d.jpg', $number), $quality);
    };
    foreach ([15, 70, 145, 210] as $i => $tone) {
        $make($i + 1, $tone);
    }
    $manifest = $directory.'/manifest.json';
    $args = ['--media-dir' => dirname($directory), '--users' => 4, '--prepare-portraits' => true];
    $this->artisan('wirechat:demo:media', $args)->assertFailed();
    $args += ['--source' => 'Generated test swatches', '--permission' => 'This isolated test only'];
    $this->artisan('wirechat:demo:media', $args + ['--dry-run' => true])->assertSuccessful();
    expect(file_exists($manifest))->toBeFalse();
    $make(4, 15, 76);
    $this->artisan('wirechat:demo:media', $args)->assertFailed();
    expect(file_exists($manifest))->toBeFalse();
    $make(4, 210);
    $this->artisan('wirechat:demo:media', $args)->assertSuccessful();
    $hash = hash_file('sha256', $manifest);
    $this->artisan('wirechat:demo:media', $args)->assertFailed();
    expect(hash_file('sha256', $manifest))->toBe($hash);
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['media-dir' => dirname($directory), 'without-media' => false]));
    $runner->run('verify');
    $runner->run('cleanup');
    expect(hash_file('sha256', $manifest))->toBe($hash)
        ->and(is_file($directory.'/001.jpg'))->toBeTrue();
});

it('preserves the last edit time when retaining an edited disappearing message', function () {
    // This seed edits the last line of the one-hour conversation before it is kept.
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro([
        'dataset' => 'winter', 'seed' => 2, 'users' => 11, 'groups' => 4, 'private' => 18,
        'days' => 7, 'messages' => 521, 'batch' => 19, 'locales' => 'lt=100',
        'replies' => 0, 'reactions' => 0, 'read' => 0, 'reference' => '2025-11-29T13:03:00+02:00',
    ]));
    $m = $this->manifest('winter');
    $message = $m->models['message']->newQuery()->findOrFail(
        $m->records('message')->where('fixture', 'story/private/3/1/7')->value('record_id')
    );
    expect($message->isEdited())->toBeTrue();
    $edited = Carbon::parse($message->meta['edited_at']);
    $kept = Carbon::parse($message->kept_at);
    expect($edited->greaterThan($message->created_at))->toBeTrue()
        ->and($kept->greaterThanOrEqualTo($edited))->toBeTrue()
        ->and($kept->lessThanOrEqualTo($m->spec->reference))->toBeTrue()
        ->and($message->updated_at->equalTo($kept))->toBeTrue();

    foreach ([$message->created_at->copy()->subSecond(), $kept->copy()->addSecond(), $m->spec->reference->addDay()] as $invalid) {
        DB::table($m->table('message'))->where('id', $message->id)->update(['kept_at' => $invalid]);
        expect(fn () => (new HistoryChecks($m))->validate())
            ->toThrow(InvalidArgumentException::class, "story/private/3/1/7 (#{$message->id})");
    }
});

it('expires only eligible messages and never replays a protected disappearing conversation', function () {
    // This job has database-wide scope. Run it only on our blank, in-memory fixture.
    expect(DB::connection()->getDatabaseName())->toBe(':memory:')->and(User::count())->toBe(0);
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro(['users' => 10, 'groups' => 2, 'private' => 10, 'messages' => 570, 'days' => 2]));
    $m = $this->manifest();
    $chat = $m->models['conversation']->newQuery()->findOrFail(
        $m->records('conversation')->where('fixture', 'private/3')->value('record_id')
    );
    $before = $chat->messages()->where('created_at', '<=', $chat->disappearing_started_at)->pluck('id');
    $after = $chat->messages()->where('created_at', '>', $chat->disappearing_started_at);
    $kept = (clone $after)->whereNotNull('kept_at')->pluck('id');
    $temporary = (clone $after)->whereNull('kept_at')->pluck('id');
    expect($before)->not->toBeEmpty()->and($kept)->not->toBeEmpty()->and($temporary)->not->toBeEmpty();
    $job = new DeleteExpiredMessagesJob;
    Carbon::withTestNow($m->spec->reference, fn () => $job->handle());
    expect($chat->messages()->whereIn('id', $temporary)->count())->toBe($temporary->count());
    Carbon::withTestNow($m->spec->reference->addHour()->addSecond(), fn () => $job->handle());
    expect($chat->messages()->whereIn('id', $temporary)->count())->toBe(0)
        ->and($chat->messages()->whereIn('id', $before)->count())->toBe($before->count())
        ->and($chat->messages()->whereIn('id', $kept)->count())->toBe($kept->count());
    expect(fn () => $runner->run('seed'))->toThrow(InvalidArgumentException::class)
        ->and($chat->messages()->whereIn('id', $temporary)->count())->toBe(0);
});

it('refuses cleanup when an unowned host morph references an account or message', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    Schema::create('reading_lists', function (Blueprint $table) {
        $table->id();
        $table->morphs('reader');
        $table->morphs('subject');
    });
    $row = [
        'reader_id' => $m->rows('user')->value('id'), 'reader_type' => $m->models['user']->getMorphClass(),
        'subject_id' => $m->rows('message')->value('id'), 'subject_type' => $m->models['message']->getMorphClass(),
    ];
    DB::table('reading_lists')->insert($row);
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'reading_lists')
        ->and($m->rows('user')->count())->toBe(4);
    DB::table('reading_lists')->where($row)->update(['reader_type' => 'unrelated']);
    expect(fn () => $runner->run('seed', ['refresh' => true]))->toThrow(InvalidArgumentException::class, 'reading_lists');
    DB::table('reading_lists')->where('subject_type', $row['subject_type'])->update(['subject_type' => 'unrelated']);
    $runner->run('cleanup');
    expect(DB::table('reading_lists')->count())->toBe(1)->and(User::count())->toBe(0);
});

it('preserves deliberate host work that names a demo record without a key or morph type', function (string $table, array $row) {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $row = array_map(fn ($value) => in_array($value, Manifest::KINDS, true) ? $m->rows($value)->value('id') : $value, $row);
    DB::table($table)->insert($row);

    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, $table)
        ->and($m->rows('user')->count())->toBe(4);
    DB::table($table)->delete();
    $runner->run('cleanup');
})->with([
    'data request' => ['account_requests', ['user_id' => 'user', 'type' => 'export', 'due_at' => '2026-01-01']],
    'administrator note' => ['admin_notes', ['user_id' => 'user']],
    'saved view' => ['admin_saved_views', ['user_id' => 'user', 'list' => 'users', 'name' => 'Mine', 'state' => '[]']],
    'member added by a demo account' => ['group_member_adds', ['participant_id' => 999_999, 'added_by' => 'user']],
    'member limit in a demo chat' => ['group_member_limits', ['conversation_id' => 'conversation', 'user_id' => 999_999]],
    'member limit on a demo account' => ['group_member_limits', ['conversation_id' => 999_999, 'user_id' => 'user']],
    'group settings' => ['group_settings', ['group_id' => 'group', 'conversation_id' => 999_999]],
    'report by a demo account' => ['reports', ['reporter_id' => 'user', 'target_type' => 'user', 'target_id' => 999_999, 'reason_code' => 'other.other']],
    'report about a demo group' => ['reports', ['reporter_id' => 999_999, 'target_type' => 'group', 'target_id' => 999_999, 'reported_group_id' => 'group', 'reason_code' => 'other.other']],
    'role' => ['role_user', ['user_id' => 'user', 'role_id' => 1]],
    'second sign-in step' => ['two_factor', ['user_id' => 'user', 'secret' => 'x', 'recovery_codes' => '[]']],
    'invitation note of another member' => ['group_member_invites', ['participant_id' => 999_999, 'invited_by_type' => User::class, 'invited_by_id' => 1]],
]);

it('removes what was only recorded about its own records and keeps the rest', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $rows = [
        'group_member_adds' => ['participant_id', $m->rows('participant')->value('id'), ['added_by' => 999_999]],
        'group_member_invites' => ['participant_id', $m->rows('participant')->value('id'), [
            'invited_by_type' => User::class, 'invited_by_id' => $m->rows('user')->value('id'),
        ]],
        'sign_ins' => ['user_id', $m->rows('user')->value('id'), ['email' => 'someone@example.test', 'succeeded' => true, 'created_at' => now()]],
        'user_sessions' => ['user_id', $m->rows('user')->value('id'), ['session_id' => 'x', 'created_at' => now(), 'last_seen_at' => now()]],
        'announcement_reads' => ['user_id', $m->rows('user')->value('id'), ['announcement_id' => 1, 'read_at' => now()]],
        'announcement_messages' => ['user_id', $m->rows('user')->value('id'), ['announcement_id' => 1, 'message_id' => 999_999]],
    ];
    foreach ($rows as $table => [$key, $owned, $values]) {
        foreach ([$owned, 999_999] as $id) {
            $token = $table === 'user_sessions' ? ['token' => "token-{$id}"] : [];
            DB::table($table)->updateOrInsert([$key => $id], $token + ($id === 999_999 && $table === 'group_member_invites'
                ? ['invited_by_type' => null, 'invited_by_id' => null] : $values));
        }
    }

    $runner->run('cleanup');
    foreach ($rows as $table => [$key]) {
        expect(DB::table($table)->pluck($key)->all())->toBe([999_999]);
    }
});

it('still accepts its accounts after they were used', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    RecipientLocale::remember(User::findOrFail($m->rows('user')->value('id')), 'lt');

    $runner->run('seed', ['refresh' => true]);
    $m = $this->manifest();
    RecipientLocale::remember(User::findOrFail($m->rows('user')->value('id')), 'lt');
    $runner->run('cleanup');
    expect(DB::table('demo_records')->count())->toBe(0);
});

it('accepts account digests recorded before later account columns existed, but no real change', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    foreach ($m->rows('user')->get() as $row) {
        $before = (array) $row;
        unset($before['blocked_at'], $before['last_locale'], $before['has_cases'], $before['is_staff']);
        $m->records('user')->where('record_id', (string) $row->id)->update(['digest' => Manifest::digest('user', $before)]);
    }
    $user = User::findOrFail($m->rows('user')->value('id'));
    RecipientLocale::remember($user, 'lt');

    foreach (['name' => 'Edited', 'blocked_at' => now(), 'has_cases' => true, 'is_staff' => true] as $column => $value) {
        $original = DB::table('users')->where('id', $user->id)->value($column);
        DB::table('users')->where('id', $user->id)->update([$column => $value]);
        expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'Changed user #'.$user->id);
        DB::table('users')->where('id', $user->id)->update([$column => $original]);
    }
    $runner->run('cleanup');
    expect(DB::table('demo_records')->count())->toBe(0);
});

it('accepts membership digests recorded before chats could be marked unread, but not a mark', function () {
    $runner = new DemoRunner;
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $table = $m->table('participant');
    if (! Schema::hasColumn($table, 'marked_unread_at')) {
        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->timestamp('marked_unread_at')->nullable());
    }
    foreach ($m->rows('participant')->get() as $row) {
        $before = (array) $row;
        unset($before['marked_unread_at']);
        $m->records('participant')->where('record_id', (string) $row->id)->update(['digest' => Manifest::digest('participant', $before)]);
    }
    $id = $m->rows('participant')->value('id');

    DB::table($table)->where('id', $id)->update(['marked_unread_at' => now()]);
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class, 'Changed participant #'.$id);
    DB::table($table)->where('id', $id)->update(['marked_unread_at' => null]);
    $runner->run('cleanup');
    expect(DB::table('demo_records')->count())->toBe(0);
});

it('limits the extra group capacity to an individual demo request and restores it after errors', function () {
    (new DemoRunner)->run('seed', $this->micro());
    $demo = Accounts::load($this->manifest())[1];
    $ordinary = User::create(['name' => 'Unaffiliated', 'email' => 'own@example.test', 'password' => bin2hex(random_bytes(16))]);
    $panel = Wirechat::getPanel('test');
    $panel->maxGroupMembers(39);
    $middleware = new DemoCapacity;
    $request = Request::create($panel->chatsRoute());
    $request->setUserResolver(fn () => $ordinary);
    $read = fn () => response((string) $panel->getMaxGroupMembers());
    expect($middleware->handle($request, $read)->getContent())->toBe('39');
    $request->setUserResolver(fn () => $demo);
    expect($middleware->handle($request, $read)->getContent())->toBe('100')
        ->and($panel->getMaxGroupMembers())->toBe(39);
    expect(fn () => $middleware->handle($request, fn () => throw new RuntimeException('aborted')))
        ->toThrow(RuntimeException::class, 'aborted')->and($panel->getMaxGroupMembers())->toBe(39);
    $env = app()['env'];
    try {
        app()['env'] = 'production';
        expect($middleware->handle($request, $read)->getContent())->toBe('39');
    } finally {
        app()['env'] = $env;
    }
});

it('verifies configured credentials after completion without exposing them or replacing hashes', function () {
    $runner = new DemoRunner;
    $original = bin2hex(random_bytes(15));
    config(['demo.password' => $original]);
    $runner->run('seed', $this->micro());
    $m = $this->manifest();
    $hash = $m->rows('user')->value('password');
    expect($m->files()->where('fixture', 'access')->exists())->toBeFalse()
        ->and(Hash::check($original, $hash))->toBeTrue();
    $replacement = bin2hex(random_bytes(15));
    config(['demo.password' => $replacement]);
    $this->artisan('wirechat:demo:verify')->assertFailed()
        ->doesntExpectOutputToContain($original)->doesntExpectOutputToContain($replacement);
    $this->artisan('wirechat:demo', ['--resume' => true])->assertFailed();
    expect($m->rows('user')->value('password'))->toBe($hash);
    config(['demo.password' => $original]);
    $this->artisan('wirechat:demo:verify')->assertSuccessful();
});

it('refuses to show generated credentials over a pipe or read a public login envelope', function () {
    (new DemoRunner)->run('seed', $this->micro());
    $m = $this->manifest();
    $password = Accounts::password($m);
    $this->artisan('wirechat:demo:accounts', ['--show-password' => true, '--no-interaction' => true])
        ->assertFailed()->doesntExpectOutputToContain($password);
    $path = Storage::disk('local')->path($m->directory().'/login.enc');
    expect(fileperms($path) & 0077)->toBe(0);
    chmod($path, 0644);
    expect(fn () => Accounts::password($m))->toThrow(InvalidArgumentException::class, 'private');
    $this->artisan('wirechat:demo:verify')->assertFailed();
});
