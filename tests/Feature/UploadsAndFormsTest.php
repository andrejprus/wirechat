<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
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
