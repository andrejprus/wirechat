<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Workbench\App\Models\User;

beforeEach(function () {
    testPanelProvider()->attachments();
    Storage::fake('public');
});

/** Send one file and return the sender, the other member and the attachment. */
function securityAttachment(UploadedFile $file, string $property = 'media'): array
{
    $sender = User::factory()->create();
    $peer = User::factory()->create();
    $conversation = $sender->createConversationWith($peer);
    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->set($property, [$file])->call('sendMessage');

    return [$sender, $peer, Attachment::latest('id')->firstOrFail()];
}

it('keeps the disk address while protection is off', function () {
    [, , $attachment] = securityAttachment(UploadedFile::fake()->image('a.png'));

    expect($attachment->url)->toBe(Storage::disk('public')->url($attachment->file_path));
});

it('serves a protected attachment to members only', function () {
    [$sender, $peer, $attachment] = securityAttachment(UploadedFile::fake()->image('a.png'));
    config(['wirechat.storage.protect_attachments' => true]);
    $url = $attachment->fresh()->url;

    expect($url)->toContain('/wirechat/attachments/'.$attachment->id);

    $this->actingAs($peer)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    auth()->logout();
    $this->get($url)->assertUnauthorized();
});

it('does not show an uploaded file that could be run as a page', function () {
    [$sender, , $attachment] = securityAttachment(
        UploadedFile::fake()->createWithContent('a.txt', '<!DOCTYPE html><script>alert(1)</script>'), 'files'
    );
    config(['wirechat.storage.protect_attachments' => true]);

    expect($attachment->file_name)->toEndWith('.txt');
    expect($this->actingAs($sender)->get($attachment->fresh()->url)->assertOk()->headers->get('Content-Disposition'))
        ->toStartWith('attachment');
});

it('does not store an upload under an extension a browser runs', function (string $name, string $property, string $content) {
    [, , $attachment] = securityAttachment(UploadedFile::fake()->createWithContent($name, $content), $property);

    expect($attachment->file_name)->not->toMatch('/\.(html?|svg|xml|php)$/');
})->with([
    'html as text' => ['a.txt', 'files', '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'],
    'svg as png' => ['a.png', 'media', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'],
    'svg as text' => ['b.txt', 'files', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'],
]);
