<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Banned;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\PastMembers;
use Wirechat\Wirechat\Livewire\Chat\Info as ChatInfo;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;

beforeEach(function () {
    testPanelProvider()->attachments()->mediaAttachments()->fileAttachments()->createGroupAction()->createChatAction();
    Storage::fake(Wirechat::storage()->disk());
});

it('renders the composer with media that has no preview', function (string $name, string $mime) {
    testPanelProvider()->mediaMimes(['png', 'heic', 'webm']);
    $user = User::factory()->create();
    test()->actingAs($user);

    $chat = Livewire::test(Chat::class, ['conversation' => $user->createGroup('g')->id])
        ->set('media', [UploadedFile::fake()->create($name, 10, $mime)])
        ->assertOk();

    // Completing an upload updates just the preview. The filename must also
    // survive the next full render of the conversation.
    expect($chat->effects['islandFragments'][0])->toContain(e($name));
    $chat->call('$refresh')->assertOk()->assertSee($name);
})->with([['photo.heic', 'image/heic'], ['clip.webm', 'video/webm']]);

it('renders the new group dialog with a photo that has no preview', function () {
    test()->actingAs(User::factory()->create());

    Livewire::test(NewGroup::class)
        ->set('photo', UploadedFile::fake()->create('scan.pdf', 10, 'application/pdf'))
        ->assertOk()
        ->call('validateDetails')
        ->assertHasErrors('photo');
});

it('keeps the old group photo when the new one cannot be saved', function (string $failure) {
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g', null, UploadedFile::fake()->image('old.png'));
    $old = $group->group->cover()->first();
    $disk = Storage::disk(Wirechat::storage()->disk());
    $component = Livewire::test(GroupInfo::class, ['conversation' => $group]);

    if ($failure === 'write') {
        $broken = Mockery::mock($disk)->makePartial();
        $broken->shouldReceive('put')->andReturnFalse();
        Storage::set(Wirechat::storage()->disk(), $broken);
    }

    if ($failure === 'row') {
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into "'.Wirechat::formatTableName('attachments').'"')) {
                throw new RuntimeException('insert failed');
            }
        });
    }

    try {
        $component->set('photo', UploadedFile::fake()->image('new.png'));
    } catch (Throwable $e) {
    }

    expect($group->group->cover()->first()?->getKey())->toBe($old->getKey())
        ->and($disk->exists($old->file_path))->toBeTrue()
        ->and($disk->allFiles(Wirechat::storage()->attachmentsDirectory()))->toHaveCount(1);
})->with(['row', 'write']);

it('replaces the group photo and removes the old file', function () {
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g', null, UploadedFile::fake()->image('old.png'));
    $old = $group->group->cover()->first();
    $disk = Storage::disk(Wirechat::storage()->disk());

    $component = Livewire::test(GroupInfo::class, ['conversation' => $group])
        ->set('photo', UploadedFile::fake()->image('new.png'))->assertOk();
    $new = $group->group->fresh()->cover;

    expect($new->original_name)->toBe('new.png')->and($group->group->cover()->count())->toBe(1)
        ->and($disk->exists($old->file_path))->toBeFalse()->and($disk->exists($new->file_path))->toBeTrue()
        ->and($component->get('cover_url'))->toContain($new->file_name);
});

it('discards the new group photo when the enclosing member transaction rolls back', function () {
    $owner = User::factory()->create();
    $disk = Storage::disk(Wirechat::storage()->disk());
    $this->actingAs($owner);

    expect(function () use ($owner, $disk) {
        DB::transaction(function () use ($owner, $disk) {
            $room = $owner->createGroup('A new group', photo: UploadedFile::fake()->image('cover.png'));
            $disk->assertExists($room->group->cover->file_path);
            throw new RuntimeException('Member insert failed');
        });
    })->toThrow(RuntimeException::class, 'Member insert failed');

    expect($disk->allFiles(Wirechat::storage()->attachmentsDirectory()))->toBe([])
        ->and(Wirechat::conversationModelClass()::count())->toBe(0);
});

it('finds nothing for a search too long for SQLite, without an error', function () {
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    $needle = str_repeat('a', 60000);

    Livewire::test(Members::class, ['conversation' => $group])->set('search', $needle)->assertOk()->assertCount('participants', 0);
    Livewire::test(Chats::class)->set('search', $needle)->assertOk();
    Livewire::test(NewGroup::class)->set('search', $needle)->assertOk()->assertSet('users', []);
});

it('refuses an array as the name or description of a new group', function (string $field) {
    $user = User::factory()->create();
    test()->actingAs($user);

    Livewire::test(NewGroup::class)->set('name', 'x')->set($field, ['a'])->call('validateDetails')->assertOk()->assertHasErrors($field);
})->with(['name', 'description']);

it('sends an attachment with a blank text as the attachment only', function () {
    $user = User::factory()->create();
    test()->actingAs($user);
    $group = $user->createGroup('g');

    Livewire::test(Chat::class, ['conversation' => $group->id])
        ->set('media', [UploadedFile::fake()->image('a.png')])->set('body', "  \n ")->call('sendMessage')->assertOk();

    expect($group->messages()->pluck('body')->all())->toBe([null]);
});

it('keeps "0" as a text sent with an attachment', function () {
    $user = User::factory()->create();
    test()->actingAs($user);
    $group = $user->createGroup('g');

    Livewire::test(Chat::class, ['conversation' => $group->id])
        ->set('media', [UploadedFile::fake()->image('a.png')])->set('body', '0')->call('sendMessage')->assertOk();

    expect($group->messages()->whereNotNull('body')->count())->toBe(1);
});

it('searches the member lists for "0"', function (string $component) {
    $owner = User::factory()->create(['name' => 'Owner']);
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    foreach (['Agent 0', 'Nobody'] as $name) {
        $member = User::factory()->create(['name' => $name, 'email' => fake()->unique()->lexify('??????').'@example.com']);
        $group->addParticipant($member);
        match ($component) {
            Banned::class => $group->participant($member)->banByAdmin($owner),
            PastMembers::class => $group->participant($member)->removeByAdmin($owner),
            default => null,
        };
    }
    $owner->update(['email' => 'owner@example.com']);

    Livewire::test($component, ['conversation' => $group])->set('search', '0')->assertSee('Agent 0')->assertDontSee('Nobody');
})->with([Members::class, Banned::class, PastMembers::class]);

it('keeps "load more" when every loaded member was removed', function () {
    $owner = User::factory()->create(['name' => 'Owner', 'email' => 'owner@example.com']);
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    foreach (range(1, 12) as $i) {
        $group->addParticipant(User::factory()->create(['name' => "Zed {$i}", 'email' => "zed{$i}@example.com"]));
    }
    $component = Livewire::test(Members::class, ['conversation' => $group])->set('search', 'Zed');

    foreach ($component->get('participants')->pluck('id') as $id) {
        $component->call('removeFromGroup', $id);
    }

    $component->assertSeeHtml('dusk="loadMoreButton"')
        ->assertDontSee(__('wirechat::chat.group.members.labels.no_members_found'));
});

it('does not show "Validation error: undefined" when an upload fails', function (string $locale) {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('node is needed to run the rendered script');
    }

    app()->setLocale($locale);
    testPanelProvider()->attachments()->mediaAttachments();

    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    $component = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id]);

    $script = collect($component->effects['scripts'] ?? [])
        ->first(fn (string $script): bool => str_contains($script, 'wirechatAttachments'));

    expect($script)->not->toBeNull();

    $js = Str::between($script, '<script>', '</script>');

    // Livewire 4 calls the upload error callback without any argument.
    $harness = <<<'JS'
        const factories = {};
        const messages = [];
        const $wire = {
            $js: (name, factory) => { factories[name] = factory; },
            upload: (model, file, done, failed) => failed(),
        };
        JS;
    $exercise = <<<'JS'
        const media = factories.wirechatAttachments('media');
        media.$dispatch = (event, detail) => {
            if (event === 'wirechat-toast') messages.push(detail.message);
        };
        media.uploadFiles([{ name: 'a.png', size: 128 }]);
        process.stdout.write(JSON.stringify(messages));
        JS;

    $process = new Process([$node, '-']);
    $process->setInput($harness."\n".$js."\n".$exercise);
    $process->mustRun();

    $messages = json_decode($process->getOutput(), true);

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toBeString()->not->toBeEmpty()->not->toContain('undefined')
        ->toBe(__('wirechat::chat.labels.upload_failed', [], $locale));
})->with(['en', 'ja']);

it('renders the chat header without querying from the view', function () {
    testPanelProvider()->groupInvitations();
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    $group->group->forceFill(['admins_must_approve_new_members' => true])->save();
    $group->group->requestToJoin(User::factory()->create());

    expect(file_get_contents(__DIR__.'/../../resources/views/livewire/chat/partials/header.blade.php'))
        ->not->toContain('pendingJoinRequests(');

    Livewire::test(Chat::class, ['conversation' => $group->id])->assertSeeHtml('latestRequestId: '.$group->group->pendingJoinRequests()->value('id').',');
});

it('does not query the database from the chat header view', function () {
    testPanelProvider()->groupInvitations();

    $auth = User::factory()->create();
    $conversation = $auth->createGroup('Group');
    $conversation->group->forceFill(['admins_must_approve_new_members' => true])->save();

    expect($conversation->group->fresh()->requiresInviteApproval())->toBeTrue();

    $requester = User::factory()->create();
    $conversation->group->joinRequests()->create([
        'requester_id' => $requester->getKey(),
        'requester_type' => $requester->getMorphClass(),
        'status' => 'pending',
    ]);

    $compiled = app('blade.compiler')->getCompiledPath(
        view('wirechat::livewire.chat.partials.header')->getPath()
    );

    // A query belongs to the header when the innermost compiled view that led to it is the header.
    $queries = [];
    $compiledDirectory = dirname($compiled);

    DB::listen(function ($query) use (&$queries, $compiled, $compiledDirectory): void {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if (isset($frame['file']) && str_starts_with($frame['file'], $compiledDirectory.DIRECTORY_SEPARATOR)) {
                if ($frame['file'] === $compiled) {
                    $queries[] = $query->sql;
                }

                return;
            }
        }
    });

    Livewire::actingAs($auth)
        ->test(Chat::class, ['conversation' => $conversation->id])
        ->assertSee(__('wirechat::chat.group.join.requests.labels.review'));

    expect($queries)->toBe([]);
});

it('renders chat info on a later request while lazy loading is prevented', function () {
    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create(['name' => 'John Peer']));

    Model::preventLazyLoading();

    try {
        Livewire::actingAs($auth)
            ->test(ChatInfo::class, ['conversation' => $conversation])
            ->assertSee('John Peer')
            ->call('$refresh')
            ->assertOk()
            ->assertSee('John Peer');
    } finally {
        Model::preventLazyLoading(false);
    }
});

it('recovers from an unavailable temporary upload without posting just the caption', function (string $type) {
    $viewer = User::factory()->create();
    $room = $viewer->createGroup('Uploads');
    $file = $type === 'files' ? UploadedFile::fake()->create('empty.pdf', 2, 'application/pdf') : UploadedFile::fake()->image('file.png');
    $chat = Livewire::actingAs($viewer)->test(Chat::class, ['conversation' => $room->getKey()])
        ->set('body', 'Caption')->set($type, [$file]);
    // Test-mode hydration touches the local file. Model a removed object on its disk.
    $name = FileUploadConfiguration::disk();
    $disk = Storage::disk($name);
    $temporary = Mockery::mock($disk)->makePartial();
    $path = FileUploadConfiguration::path($chat->get($type)[0]->getFilename(), false);
    $temporary->shouldReceive('exists')->with($path)->andReturnFalse();
    $temporary->shouldReceive('readStream')->with($path)->andReturnFalse();
    Storage::set($name, $temporary);
    try {
        $chat->call('sendMessage');
    } finally {
        Storage::set($name, $disk);
    }

    $chat->assertOk()->assertHasErrors($type)
        ->assertDispatched('wirechat-toast')->assertSet('body', 'Caption')->assertSet($type, []);
    expect($room->messages()->count())->toBe(0);
    $chat->set('files', [UploadedFile::fake()->create('resend.pdf', 1, 'application/pdf')])
        ->call('sendMessage')->assertHasNoErrors()->assertSet('body', null);
    expect($room->messages()->count())->toBe(2);
})->with(['files', 'media']);

it('rejects invalid upload entries before rendering a preview and keeps the draft', function (string $type) {
    $viewer = User::factory()->create();
    $room = $viewer->createGroup('Uploads');
    Livewire::actingAs($viewer)->test(Chat::class, ['conversation' => $room->getKey()])
        ->set('body', 'Draft')->set($type, ['string instead of a file'])
        ->assertHasErrors($type)->assertSet($type, [])->assertSet('body', 'Draft');
    expect($room->messages()->count())->toBe(0);
})->with(['files', 'media']);

it('removes nested upload errors after removal without losing other validation errors', function () {
    testPanelProvider()->fileMimes(['pdf']);
    $viewer = User::factory()->create();
    $room = $viewer->createGroup('Uploads');
    $chat = Livewire::actingAs($viewer)->test(Chat::class, ['conversation' => $room->getKey()])
        ->set('files', [UploadedFile::fake()->image('file.png')])
        ->call('sendMessage')->assertHasErrors('files.0');
    $chat->call('_removeUpload', 'files', $chat->get('files')[0]->getFilename())
        ->assertSet('files', [])->assertHasNoErrors('files.0')
        ->call('sendMessage')->assertHasErrors('body')
        ->call('resetAttachmentErrors')->assertHasErrors('body');
});

it('applies the upload limit to the whole selection and keeps valid parts for retry', function () {
    testPanelProvider()->maxUploads(1);
    $viewer = User::factory()->create();
    $room = $viewer->createGroup('Uploads');
    $chat = Livewire::actingAs($viewer)->test(Chat::class, ['conversation' => $room->getKey()])
        ->set('media', [UploadedFile::fake()->image('photo.png')])
        ->set('files', [UploadedFile::fake()->create('file.pdf', 2, 'application/pdf')])
        ->set('body', 'Draft')->call('sendMessage')->assertHasErrors('files')
        ->assertDispatched('wirechat-toast')->assertSet('body', 'Draft')
        ->assertCount('media', 1)->assertCount('files', 1);
    expect($room->messages()->count())->toBe(0);
    $chat->call('_removeUpload', 'files', $chat->get('files')[0]->getFilename())
        ->call('sendMessage')->assertHasNoErrors()->assertSet('media', [])->assertSet('files', []);
    expect($room->messages()->count())->toBe(2);
});

it('queues direct to S3 uploads without starting twice or using a multiple upload', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('node is needed to run the rendered script');
    }

    config(['livewire.temporary_file_upload.disk' => 'cloud', 'filesystems.disks.cloud.driver' => 's3']);
    testPanelProvider()->attachments()->maxUploads(3)->fileMimes(['txt']);
    $user = User::factory()->create();
    $conversation = $user->createConversationWith(User::factory()->create());
    $component = Livewire::actingAs($user)->test(Chat::class, ['conversation' => $conversation->getKey()]);
    $script = collect($component->effects['scripts'] ?? [])->first(fn (string $script) => str_contains($script, 'wirechatAttachments'));
    $harness = <<<'JS'
        const assert = require('node:assert/strict');
        const started = [], warnings = [], transfer = {};
        let done, cancel, factory;
        const $wire = {
            files: [], media: ['previous'],
            $js: (name, value) => factory = value,
            upload(model, file, finished, failed, progress, cancelled) {
                started.push([model, file.name]);
                done = finished;
                cancel = cancelled;
                progress({detail: {progress: 100}});
            },
        };
        JS;
    $exercise = <<<'JS'
        const picker = factory('files', transfer);
        picker.$dispatch = (event, detail) => warnings.push(detail.message);
        const select = (...names) => picker.handleFileSelect({
            target: {files: names.map(name => ({ name, size: 12 }))},
        });
        select('one.txt', 'two.TXT', 'extra.txt');
        select('concurrent.txt');
        assert.equal(warnings.length, 1);
        assert.deepEqual(started, [['files', 'one.txt']]);
        assert.equal(transfer.field, 'files');
        done();
        queueMicrotask(() => {
            assert.deepEqual(started[1], ['files', 'two.TXT']);
            assert.equal(transfer.field, 'files');
            cancel();
            assert.equal(transfer.field, null);
            select('again.txt', 'last.txt');
            transfer.disposed = true;
            done();
            queueMicrotask(() => assert.equal(started.length, 3));
        });
        JS;

    $process = new Process([$node, '-']);
    $process->setInput($harness."\n".Str::between($script, '<script>', '</script>')."\n".$exercise);
    $process->run();
    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());
});
