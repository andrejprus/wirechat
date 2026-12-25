<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info as GroupInfo;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Support\Thumbnails;

beforeEach(function () {
    Storage::fake('public');
    testPanelProvider()->registerRoutes(true);
    testPanelProvider()->imageThumbnails();
    $this->auth = User::factory()->create();
    $this->peer = User::factory()->create();
    $this->conversation = $this->auth->createConversationWith($this->peer);
});

/** An image file as a camera writes it: 1600x800 pixels, to be shown turned by 90 degrees, with a comment. */
function rotatedJpeg(): string
{
    $image = imagecreatetruecolor(1600, 800);
    imagefilledrectangle($image, 0, 0, 799, 799, imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, 800, 0, 1599, 799, imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();

    // EXIF: Orientation = 6 and Artist = "SecretName".
    $ifd = pack('n', 2)
        .pack('nnNnn', 0x0112, 3, 1, 6, 0)
        .pack('nnNN', 0x013B, 2, 11, 38)
        .pack('N', 0)."SecretName\0";
    $exif = "Exif\0\0MM\0*".pack('N', 8).$ifd;

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
}

function imageAttachment($test, string $bytes, string $mime = 'image/jpeg', string $name = 'photo.jpg')
{
    Storage::disk('public')->put("attachments/{$name}", $bytes);

    return $test->auth->sendMessageTo($test->conversation, 'look')->attachment()->create([
        'file_path' => "attachments/{$name}", 'file_name' => $name, 'original_name' => $name, 'mime_type' => $mime, 'url' => "/storage/attachments/{$name}",
    ]);
}

function png(int $width, int $height): string
{
    // The file is removed with the object, so it is kept while it is read.
    $file = UploadedFile::fake()->image('a.png', $width, $height);

    return file_get_contents($file->getRealPath());
}

it('serves an upright WebP copy without the metadata, and keeps it', function () {
    $attachment = imageAttachment($this, rotatedJpeg());
    $url = $attachment->thumbnailUrl('large', testPanelProvider());

    $response = $this->actingAs($this->peer)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $copy = $response->baseResponse->getFile()->getContent();
    [$width, $height] = getimagesizefromstring($copy);

    // Turned upright: the red left half is now on top.
    $top = imagecolorsforindex($image = imagecreatefromstring($copy), imagecolorat($image, 10, 10));

    expect([$width, $height])->toBe([480, 960])
        ->and($top['red'])->toBeGreaterThan(200)
        ->and($top['blue'])->toBeLessThan(60)
        ->and($copy)->not->toContain('SecretName')->not->toContain('Exif');

    Storage::disk('public')->assertExists('attachments/photo.jpg.large.webp');
});

it('never enlarges, and offers only the two sizes', function () {
    $attachment = imageAttachment($this, png(40, 20), 'image/png', 'tiny.png');
    $url = $attachment->thumbnailUrl('small', testPanelProvider());

    $copy = $this->actingAs($this->auth)->get($url)->assertOk()->baseResponse->getFile()->getContent();

    expect(array_slice(getimagesizefromstring($copy), 0, 2))->toBe([40, 20]);
    $this->get(str_replace('/small', '/enormous', $url))->assertNotFound();
});

it('answers 404 to anybody who may not download the file', function () {
    $url = imageAttachment($this, png(40, 20), 'image/png', 'a.png')->thumbnailUrl('small', testPanelProvider());

    $this->get($url)->assertUnauthorized();
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs($this->auth)->get(str_replace('/attachments/', '/attachments/999', $url))->assertNotFound();
    Storage::disk('public')->assertMissing('attachments/a.png.small.webp');
});

it('hides the copy of a pending message request like the file', function () {
    testPanelProvider()->messageRequests();
    $stranger = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = $stranger->sendMessageRequestTo($recipient);
    $this->auth = $stranger;
    $this->conversation = $conversation;
    $url = imageAttachment($this, png(40, 20), 'image/png', 'r.png')->thumbnailUrl('small', testPanelProvider());

    expect($conversation->fresh()->hidesAttachmentsFrom($recipient, testPanelProvider()))->toBeTrue();
    $this->actingAs($recipient)->get($url)->assertNotFound();
});

it('serves the file as it is when it cannot be resized', function (Closure $bytes, string $mime) {
    $original = $bytes();
    $url = imageAttachment($this, $original, $mime, 'x.img')->thumbnailUrl('small', testPanelProvider());

    $response = $this->actingAs($this->auth)->get($url)->assertOk();

    expect($response->baseResponse->getFile()->getContent())->toBe($original);
    Storage::disk('public')->assertMissing('attachments/x.img.small.webp');
})->with([
    'animated WebP' => [fn () => 'RIFF'.pack('V', 22).'WEBPVP8X'.pack('V', 10).chr(2).str_repeat("\0", 3)."\x07\0\0\x07\0\0", 'image/webp'],
    'APNG' => [fn () => str_replace('IDAT', 'acTL'.'IDAT', png(20, 20)), 'image/png'],
    'huge dimensions' => [fn () => substr_replace(png(20, 20), pack('NN', 20000, 20000), 16, 8), 'image/png'],
    'not an image' => [fn () => 'just text', 'image/jpeg'],
]);

it('keeps the original address for SVG, GIF, a panel without thumbnails and a missing size', function () {
    $panel = testPanelProvider();

    expect(imageAttachment($this, '<svg/>', 'image/svg+xml', 'a.svg')->thumbnailUrl('small', $panel))->toBeNull()
        ->and(imageAttachment($this, 'GIF89a', 'image/gif', 'a.gif')->thumbnailUrl('small', $panel))->toBeNull();

    $attachment = imageAttachment($this, png(20, 20), 'image/png', 'a.png');
    $url = $attachment->thumbnailUrl('small', $panel);
    $panel->imageThumbnails(false);

    expect($attachment->thumbnailUrl('small', $panel))->toBeNull();
    $this->actingAs($this->auth)->get($url)->assertNotFound();
});

it('links the chat image to the copy only on a panel with thumbnails', function (bool $enabled) {
    testPanelProvider()->imageThumbnails($enabled);
    $attachment = imageAttachment($this, png(20, 20), 'image/png', 'a.png');

    $chat = Livewire::actingAs($this->auth)->test(Chat::class, ['conversation' => $this->conversation->id]);

    $enabled
        ? $chat->assertSeeHtml('src="'.e($attachment->thumbnailUrl('large', testPanelProvider())).'"')
        : $chat->assertSeeHtml('src="'.e($attachment->url).'"')->assertDontSeeHtml('/large?');
})->with([true, false]);

it('shows the group photo resized to members, and removes the copies with the file', function () {
    $group = $this->auth->createGroup('Team');
    $group->group->cover()->create(['file_path' => 'attachments/cover.png', 'file_name' => 'cover.png', 'original_name' => 'cover.png', 'mime_type' => 'image/png', 'url' => '/c.png']);
    Storage::disk('public')->put('attachments/cover.png', png(600, 600));
    $cover = $group->group->fresh()->cover;
    $small = $cover->thumbnailUrl('small', testPanelProvider());

    $this->auth->sendMessageTo($group, 'hi');
    $this->actingAs($this->auth);
    Livewire::test(Chats::class)->assertSeeHtml(e($small));
    Livewire::test(Chat::class, ['conversation' => $group->id])->assertSeeHtml(e($small));
    Livewire::test(GroupInfo::class, ['conversation' => $group, 'panel' => testPanelProvider()->getId()])
        ->assertSet('cover_url', $cover->thumbnailUrl('large', testPanelProvider()));

    $this->get($small)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->actingAs($this->peer)->get($small)->assertNotFound();

    $cover->delete();

    Storage::disk('public')->assertMissing(['attachments/cover.png', Thumbnails::path('attachments/cover.png', 'small')]);
});

it('works beside protected attachments', function () {
    config(['wirechat.storage.protect_attachments' => true]);
    $attachment = imageAttachment($this, png(300, 300), 'image/png', 'p.png');

    expect($attachment->fresh()->url)->toContain('/wirechat/attachments/'.$attachment->id.'?')
        ->and($attachment->thumbnailUrl('small', testPanelProvider()))->toContain('/wirechat/attachments/'.$attachment->id.'/small?');
    $this->actingAs($this->peer)->get($attachment->thumbnailUrl('small', testPanelProvider()))->assertOk();
    $this->get($attachment->fresh()->url)->assertOk();
});

it('serves the file and leaves nothing behind when the copy cannot be written', function (string $method, Closure $failure) {
    $original = png(600, 600);
    $url = imageAttachment($this, $original, 'image/png', 'w.png')->thumbnailUrl('small', testPanelProvider());
    $disk = Mockery::mock(Storage::disk('public'));
    $disk->shouldReceive($method)->andReturnUsing($failure);
    Storage::set('public', $disk);

    $response = $this->actingAs($this->auth)->get($url)->assertOk();

    expect($response->baseResponse->getFile()->getContent())->toBe($original)
        ->and(glob($disk->path('attachments').'/w.png.*'))->toBe([]);
})->with([
    'write refused' => ['put', fn () => false],
    'rename refused' => ['move', fn () => false],
    'rename throws' => ['move', fn () => throw new RuntimeException('disk')],
]);
