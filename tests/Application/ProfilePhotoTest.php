<?php

use App\Livewire\Account\Profile;
use App\Models\Admin;
use App\Models\User;
use App\Services\Account\ProfilePhoto;
use App\Services\Account\UpdateProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function profileCropData(int $width = 512, string $suffix = ''): string
{
    $image = imagecreatetruecolor($width, 512);
    imagefill($image, 0, 0, imagecolorallocate($image, 60, 120, 210));
    ob_start();
    imagejpeg($image);

    return 'data:image/jpeg;base64,'.base64_encode(ob_get_clean().$suffix);
}

beforeEach(function () {
    // Independent serial and parallel test processes can run in the same checkout.
    $disk = Storage::fake('profile-photos-'.getmypid());
    Storage::set('local', $disk);
    $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($disk->path('')));
});

it('offers the picker only when JPEG processing is available and always permits name editing', function () {
    $user = User::factory()->create();
    $editor = Livewire::actingAs($user)->test(Profile::class);
    if (ProfilePhoto::supported()) {
        $editor->assertSeeHtml('dusk="settings-photo-file"');
    } else {
        $editor->assertDontSeeHtml('dusk="settings-photo-file"');
    }

    $editor->set('name', 'Updated name')->call('save')->assertHasNoErrors();
    expect($user->fresh()->name)->toBe('Updated name');
});

it('keeps new installations and repairs older users tables without removing existing values', function () {
    $repair = require __DIR__.'/../../database/app-migrations/2026_12_26_000001_add_missing_avatar_url_to_users_table.php';
    $user = User::factory()->create(['avatar_url' => 'https://example.test/legacy.png']);
    $repair->up();
    $repair->down();
    expect($user->fresh()->avatar_url)->toBe('https://example.test/legacy.png');

    config(['database.connections.legacy_photo' => ['driver' => 'sqlite', 'database' => ':memory:']]);
    $original = DB::getDefaultConnection();
    DB::setDefaultConnection('legacy_photo');
    try {
        $repair->up();
        expect(Schema::hasTable('users'))->toBeFalse();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('users')->insert(['name' => 'Existing']);
        $repair->up();
        expect(Schema::hasColumn('users', 'avatar_url'))->toBeTrue()
            ->and(DB::table('users')->value('avatar_url'))->toBeNull();
        DB::table('users')->update(['avatar_url' => 'kept.jpg']);
        $repair->down();
        $repair->up();
        expect(DB::table('users')->value('avatar_url'))->toBe('kept.jpg')
            ->and(DB::table('users')->value('name'))->toBe('Existing');
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('legacy_photo');
    }
});

it('saves only the normalized square and serves it to verified application members', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $data = profileCropData(suffix: 'discard-this-extra-data');
    Livewire::actingAs($user)->test(Profile::class)
        ->set('name', 'Updated')
        ->call('save', $data)
        ->assertHasNoErrors()->assertDontSee('data:image/jpeg;base64,')
        ->assertDispatched('wc-profile-updated')->assertDispatched('closeChatListDrawer');

    $path = $user->refresh()->avatar_url;
    $url = $user->wirechat_avatar_url;
    $jpeg = Storage::disk('local')->get($path);
    expect($path)->toMatch('~^profile-photos/'.$user->id.'/[a-f0-9]{40}\.jpg$~')
        ->and($url)->toBe('/'.$path)
        ->and($user->name)->toBe('Updated')
        ->and($user->toArray())->not->toHaveKey('avatar_url')
        ->and($jpeg)->not->toContain('discard-this-extra-data')
        ->and(array_slice(getimagesizefromstring($jpeg), 0, 3))->toBe([512, 512, IMAGETYPE_JPEG])
        ->and($other->refresh()->avatar_url)->toBeNull();
    Livewire::test(Index::class)->assertSeeHtml('src="'.$url.'"');
    actingAs($other);
    $response = get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store', 'private')
        ->and($response->streamedContent())->toBe($jpeg);
    get(str_replace('/'.$user->id.'/', '/'.$other->id.'/', $url))->assertNotFound();
    get('/profile-photos/'.$user->id.'/'.str_repeat('a', 40).'.jpg')->assertNotFound();
    Storage::disk('local')->delete($path);
    get($url)->assertNotFound();
})->skip(! ProfilePhoto::supported(), 'GD with JPEG support is required for photo uploads.');

it('allows name editing on a pre-repair application without an avatar column', function () {
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');
    Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_url'));
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(Profile::class)
        ->assertDontSeeHtml('dusk="settings-photo-file"')
        ->set('name', 'Updated name')->call('save')->assertHasNoErrors();

    expect($user->refresh()->name)->toBe('Updated name')
        ->and($user->wirechat_avatar_url)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('denies the current photo URL outside verified application accounts', function (string $viewer) {
    $user = User::factory()->create();
    $path = 'profile-photos/'.$user->id.'/'.str_repeat('b', 40).'.jpg';
    $user->forceFill(['avatar_url' => $path])->save();
    Storage::disk('local')->put($path, 'private');
    if ($viewer === 'guest') {
        get('/'.$path)->assertRedirect(route('login'));
    } elseif ($viewer === 'unverified') {
        actingAs(User::factory()->unverified()->create());
        get('/'.$path)->assertRedirect(route('verification.notice'));
    } else {
        actingAs(Admin::factory()->create());
        get('/'.$path)->assertForbidden();
    }
})->with(['guest', 'unverified', 'foreign model']);

it('rejects a stale editor after switching users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $editor = Livewire::actingAs($owner)->test(Profile::class)->set('name', 'Invalid');
    Livewire::actingAs($other);
    $editor->call('save')->assertForbidden();
    expect($owner->fresh()->name)->toBe($owner->name)
        ->and($other->fresh()->name)->toBe($other->name);
});

it('locks the profile identity and version across requests', function (string $property) {
    $editor = Livewire::actingAs(User::factory()->create())->test(Profile::class);
    expect(fn () => $editor->set($property, 'changed'))->toThrow(CannotUpdateLockedPropertyException::class);
})->with(['owner', 'version']);

it('refuses to save after the account loses verification', function () {
    $user = User::factory()->create();
    $editor = Livewire::actingAs($user)->test(Profile::class)->set('name', 'Unverified');
    User::whereKey($user)->update(['email_verified_at' => null]);
    $editor->call('save')->assertForbidden();
    expect($user->fresh()->name)->toBe($user->name);
});

it('prevents a stale tab from overwriting changes to the profile', function () {
    $user = User::factory()->create();
    $editor = Livewire::actingAs($user)->test(Profile::class)->set('name', 'Stale');
    $user->newQuery()->whereKey($user)->update(['name' => 'Newer']);
    $editor->call('save')->assertHasErrors('name')->assertNotDispatched('closeChatListDrawer');
    expect($user->refresh()->name)->toBe('Newer');
});

it('preserves the current photo when an older editor attempts to remove it', function () {
    $user = User::factory()->create(['name' => 'Original']);
    $first = 'profile-photos/'.$user->getKey().'/'.str_repeat('a', 40).'.jpg';
    $second = 'profile-photos/'.$user->getKey().'/'.str_repeat('b', 40).'.jpg';
    $user->forceFill(['avatar_url' => $first])->save();
    $editor = Livewire::actingAs($user)->test(Profile::class)->set('name', 'Obsolete change');

    Storage::disk('local')->put($second, 'replacement');
    $user->newQuery()->whereKey($user)->update(['avatar_url' => $second]);
    $editor->call('save', 'remove')->assertHasErrors('name')
        ->assertSee(__('app::auth.photo.stale'))
        ->assertNotDispatched('wc-profile-updated')->assertNotDispatched('closeChatListDrawer');

    expect($user->refresh()->name)->toBe('Original')
        ->and($user->avatar_url)->toBe($second);
    Storage::disk('local')->assertExists($second);
    Livewire::test(Profile::class)->assertSet('name', 'Original')
        ->assertSeeHtml('src="'.$user->wirechat_avatar_url.'"');
});

it('rejects arbitrary payloads before writing any changes', function (mixed $payload) {
    $user = User::factory()->create(['name' => 'Original']);
    Livewire::actingAs($user)->test(Profile::class)
        ->set('name', 'Ignore')->call('save', $payload)
        ->assertHasErrors('photo')->assertNotDispatched('wc-profile-updated')->assertNotDispatched('closeChatListDrawer');

    expect($user->refresh()->name)->toBe('Original')
        ->and($user->avatar_url)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'foreign path' => ['profile-photos/42/'.str_repeat('d', 40).'.jpg'],
    'array' => [['remove']],
    'unexpected removal' => ['remove'],
    'invalid base64' => ['data:image/jpeg;base64,???'],
    'SVG' => ['data:image/jpeg;base64,'.base64_encode('<svg></svg>')],
    'too large' => fn () => 'data:image/jpeg;base64,'.str_repeat('A', 700000),
]);

it('rejects a non-square crop, a mislabeled PNG or an invalid name and keeps the previous profile', function () {
    $user = User::factory()->create();
    ob_start();
    imagepng(imagecreatetruecolor(512, 512));
    $png = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
    Livewire::actingAs($user)->test(Profile::class)
        ->call('save', profileCropData(513))->assertHasErrors('photo')
        ->call('save', $png)->assertHasErrors('photo')
        ->set('name', ' ')->call('save', profileCropData())->assertHasErrors('name');

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and($user->fresh()->name)->toBe($user->name);
})->skip(! ProfilePhoto::supported() || ! function_exists('imagepng'));

it('never treats an external URL or another account path as an owned file', function (string $legacy) {
    $user = User::factory()->create(['avatar_url' => $legacy]);
    Storage::disk('local')->put($legacy, 'legacy');
    expect($user->wirechat_avatar_url)->toBeNull();
    Livewire::actingAs($user)->test(Profile::class)
        ->assertDontSeeHtml('dusk="settings-photo-file"')
        ->call('save', 'remove')->assertHasErrors('photo')
        ->set('name', 'Name only')->call('save')->assertHasNoErrors();
    expect($user->refresh()->avatar_url)->toBe($legacy)->and($user->name)->toBe('Name only');
    $user->delete();
    Storage::disk('local')->assertExists($legacy);
})->with(['profile-photos/999/'.str_repeat('c', 40).'.jpg', 'accounts/notes.txt', 'https://example.test/test.jpg']);

it('rotates the URL on replacement and retires files only after successful commits', function () {
    $user = User::factory()->create();
    Livewire::actingAs($user)->test(Profile::class)->call('save', profileCropData())->assertHasNoErrors();
    $old = $user->refresh()->avatar_url;
    Livewire::test(Profile::class)->set('name', 'Rename')->call('save')->assertHasNoErrors();
    expect($user->refresh()->avatar_url)->toBe($old);

    $service = new UpdateProfile;
    $db = $user->getConnection();
    $db->beginTransaction();
    $service->handle($user, UpdateProfile::version($user), 'Interim', profileCropData());
    $interim = $user->avatar_url;
    Storage::disk('local')->assertExists([$old, $interim]);
    $db->rollBack();
    expect($user->refresh()->name)->toBe('Rename')->and($user->avatar_url)->toBe($old);
    Storage::disk('local')->assertMissing($interim)->assertExists($old);

    Livewire::test(Profile::class)->call('save', profileCropData())->assertHasNoErrors();
    $new = $user->refresh()->avatar_url;
    expect($new)->not->toBe($old);
    Storage::disk('local')->assertMissing($old)->assertExists($new);
    get('/'.$old)->assertNotFound();
    Livewire::test(Profile::class)->call('save', 'remove')->assertHasNoErrors();
    expect($user->refresh()->avatar_url)->toBeNull()->and($user->wirechat_avatar_url)->toBeNull();
    Storage::disk('local')->assertMissing($new);
    get('/'.$new)->assertNotFound();
})->skip(! ProfilePhoto::supported());

it('cleans up a managed photo when the account is deleted', function () {
    $user = User::factory()->create();
    $path = 'profile-photos/'.$user->id.'/'.str_repeat('c', 40).'.jpg';
    Storage::disk('local')->put($path, 'test');
    $user->forceFill(['avatar_url' => $path])->save();
    $user->delete();
    Storage::disk('local')->assertMissing($path);
});

it('keeps the previous file and name when saving is vetoed or storage fails', function (string $failure) {
    $user = User::factory()->create(['name' => 'Original']);
    Livewire::actingAs($user)->test(Profile::class)->call('save', profileCropData())->assertHasNoErrors();
    $old = $user->refresh()->avatar_url;
    $disk = Storage::disk('local');
    Exceptions::fake();
    if ($failure === 'veto') {
        User::saving(static fn () => false);
    } else {
        $mock = Mockery::mock($disk)->makePartial();
        $mock->shouldReceive('put')->once()->andReturnFalse();
        Storage::set('local', $mock);
    }
    Livewire::test(Profile::class)->set('name', 'Discard')->call('save', profileCropData())
        ->assertHasErrors('photo')->assertNotDispatched('wc-profile-updated')->assertNotDispatched('closeChatListDrawer');

    Exceptions::assertReported(RuntimeException::class);
    expect($user->refresh()->name)->toBe('Original')
        ->and($user->avatar_url)->toBe($old)
        ->and($disk->allFiles())->toBe([$old]);
})->with(['veto', 'write'])->skip(! ProfilePhoto::supported());
