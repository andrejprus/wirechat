<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chat\Group\Members\Members;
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

it('finds nothing for a search too long for SQLite, without an error', function () {
    $owner = User::factory()->create();
    test()->actingAs($owner);
    $group = $owner->createGroup('g');
    $needle = str_repeat('a', 60000);

    Livewire::test(Members::class, ['conversation' => $group])->set('search', $needle)->assertOk()->assertCount('participants', 0);
    Livewire::test(Chats::class)->set('search', $needle)->assertOk();
    Livewire::test(NewGroup::class)->set('search', $needle)->assertOk()->assertSet('users', []);
});
