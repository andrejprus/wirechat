<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    Livewire::test(Chat::class, ['conversation' => $user->createGroup('g')->id])
        ->set('media', [UploadedFile::fake()->create($name, 10, $mime)])
        ->assertOk()
        ->assertSee($name);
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

it('does not show "Validation error: undefined" when an upload fails', function () {
    $node = (new ExecutableFinder)->find('node');

    if ($node === null) {
        $this->markTestSkipped('node is needed to run the rendered script');
    }

    testPanelProvider()->attachments()->mediaAttachments();

    $auth = User::factory()->create();
    $conversation = $auth->createConversationWith(User::factory()->create());

    $component = Livewire::actingAs($auth)->test(Chat::class, ['conversation' => $conversation->id]);

    $script = collect($component->effects['scripts'] ?? [])
        ->first(fn (string $script): bool => str_contains($script, "Alpine.data('attachments'"));

    expect($script)->not->toBeNull();

    $js = Str::between($script, '<script>', '</script>');

    // Livewire 4 calls the upload error callback without any argument.
    $harness = <<<'JS'
        let factory;
        const messages = [];
        const Alpine = { data: (name, f) => { factory = f; } };
        const $wire = { upload: (model, file, done, failed) => failed() };
        const $dispatch = (event, detail) => messages.push(detail.message);
        const $js = () => {};
        JS;

    $process = new Process([$node, '-']);
    $process->setInput($harness."\n".$js."\nfactory('media').uploadFiles([{ name: 'a.png' }]);\nprocess.stdout.write(JSON.stringify(messages));");
    $process->mustRun();

    $messages = json_decode($process->getOutput(), true);

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toBeString()->not->toBeEmpty()->not->toContain('undefined');
});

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
