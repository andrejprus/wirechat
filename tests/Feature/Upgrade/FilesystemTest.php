<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;

// "Local filesystem disk default root path" (Laravel 12 guide).

test('the framework default of the local disk is storage/app/private', function () {
    $framework = require dirname(__DIR__, 3).'/vendor/laravel/framework/config/filesystems.php';

    expect($framework['disks']['local']['root'])->toEndWith('app/private');
});

test('uploads stay on the package disk when the application default is local', function () {
    testPanelProvider()->attachments();
    config(['filesystems.default' => 'local']);
    Storage::fake('local');
    Storage::fake('public');

    $sender = User::factory()->create();
    $conversation = $sender->createConversationWith(User::factory()->create());

    Livewire::actingAs($sender)->test(Chat::class, ['conversation' => $conversation->id])
        ->set('files', [UploadedFile::fake()->create('notes.pdf', 1)])
        ->call('sendMessage')
        ->assertHasNoErrors();

    $path = Attachment::query()->sole()->file_path;

    expect(Wirechat::storage()->disk())->toBe('public');
    Storage::disk('public')->assertExists($path);
    Storage::disk('local')->assertMissing($path);
});
