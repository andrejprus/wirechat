<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\New\Group as NewGroup;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;

// "Image validation now excludes SVGs" (Laravel 12 guide).

beforeEach(function () {
    // The dialogs answer 403 while the panel has their action off.
    testPanelProvider()->createChatAction()->createGroupAction();
    Storage::fake('public');
    testPanelProvider()->attachments();
});

function svgUpload(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>');
}

test('an SVG is refused as the photo of an existing group', function () {
    $owner = User::factory()->create();
    $conversation = $owner->createGroup('Group');

    Livewire::actingAs($owner)->test(Info::class, ['conversation' => $conversation])
        ->set('photo', svgUpload())
        ->assertHasErrors('photo');

    expect(Attachment::count())->toBe(0);
});

test('an SVG is refused as the photo of a new group', function () {
    Livewire::actingAs(User::factory()->create())->test(NewGroup::class)
        ->set('photo', svgUpload())
        ->assertHasErrors('photo');
});

test('an SVG is refused as a message attachment', function (string $property) {
    $sender = User::factory()->create();
    $conversation = $sender->createConversationWith(User::factory()->create());

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->set($property, [svgUpload()])
        ->call('sendMessage')
        ->assertOk()
        ->assertHasErrors("{$property}.0");

    expect(Message::count())->toBe(0)
        ->and(Attachment::count())->toBe(0);
})->with(['media', 'files']);
