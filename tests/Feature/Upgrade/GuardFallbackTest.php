<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Livewire\Chat\Chat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\WirechatServiceProvider;

// The array_find() guard lookups of the PHP 8.6 pass: a panel with two guards
// and a user who is signed in on the second one only.

beforeEach(function () {
    config([
        'auth.guards.admin' => ['driver' => 'session', 'provider' => 'admins'],
        'auth.providers.admins' => ['driver' => 'eloquent', 'model' => Admin::class],
    ]);
    testPanelProvider()->guards(['web', 'admin'])->attachments();

    $this->admin = Admin::factory()->create();
    $this->conversation = $this->admin->createConversationWith(User::factory()->create());
});

function signInOnSecondGuardOnly(Admin $admin): void
{
    Auth::guard('admin')->setUser($admin);
    Auth::shouldUse('web');
}

test('a protected attachment is served to a member signed in on the second guard', function () {
    Storage::fake('public');
    config(['wirechat.storage.protect_attachments' => true]);

    Livewire::actingAs($this->admin, 'admin')->test(Chat::class, ['conversation' => $this->conversation->id])
        ->set('files', [UploadedFile::fake()->create('notes.pdf', 1)])
        ->call('sendMessage')
        ->assertHasNoErrors();

    $url = Attachment::query()->sole()->url;
    signInOnSecondGuardOnly($this->admin);

    $this->get($url)->assertOk();
});

test('broadcast channels fall back to the guard the user is signed in on', function (string $channel) {
    (new WirechatServiceProvider(app()))->boot();
    signInOnSecondGuardOnly($this->admin);

    $arguments = $channel === 'conversation'
        ? [$this->conversation->getKey()]
        : [MorphClassResolver::encode($this->admin->getMorphClass()), $this->admin->getKey()];
    $pattern = $channel === 'conversation'
        ? 'test.conversation.{conversationId}'
        : 'test.participant.{encodedType}.{id}';

    $callback = Broadcast::driver()->getChannels()->get($pattern);

    expect($callback(null, ...$arguments))->toBeTrue();
})->with(['conversation', 'participant']);
