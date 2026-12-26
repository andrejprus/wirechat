<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Info;
use Wirechat\Wirechat\Livewire\Chats\Chats;
use Wirechat\Wirechat\Livewire\New\Chat as NewChat;
use Wirechat\Wirechat\Panel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

function member(string $name, string $email, bool $verified = true): User
{
    $user = User::create(['name' => $name, 'email' => $email, 'password' => 'secret-password']);
    $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();

    return $user;
}

/** Registers through the form and returns the link of the one mail sent. */
function registerAndReadLink(): array
{
    Notification::fake();

    post('/register', [
        'name' => 'New Member',
        'email' => 'new@example.test',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'new@example.test')->firstOrFail();
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);

    return [$user, Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl];
}

it('opens the admin panel to listed addresses only', function () {
    actingAs(member('Other', 'other@example.test'))->get('/admin')->assertNotFound();
    // Another browser: a session belongs to one password (AuthenticateSession).
    session()->flush();
    actingAs(member('Boss', 'boss@example.test'))->get('/admin')->assertOk();
});

it('opens the admin panel to nobody without a list', function () {
    config(['admin.emails' => []]);

    actingAs(member('Boss', 'boss@example.test'))->get('/admin')->assertNotFound();
    get('/test')->assertOk();
});

it('refuses Livewire requests of the admin panel', function () {
    actingAs(member('Other', 'other@example.test'));

    Livewire::test(Chats::class, ['panel' => 'admin'])->assertStatus(403);
});

it('closes an open admin page when the user is taken off the list', function () {
    actingAs(member('Boss', 'boss@example.test'));
    $component = Livewire::test(Chats::class, ['panel' => 'admin'])->assertOk();

    config(['admin.emails' => []]);

    $component->call('$refresh')->assertStatus(403);
});

it('keeps an unverified user out of every panel, a listed one too', function (string $url) {
    actingAs(member('Boss', 'boss@example.test', verified: false));

    get($url)->assertRedirect(route('verification.notice'));
    Livewire::test(Chats::class, ['panel' => trim($url, '/')])->assertStatus(403);
})->with(['/test', '/admin']);

it('opens the chats after the signed link', function () {
    [$user, $link] = registerAndReadLink();

    get('/email/verify')->assertOk()->assertSee('new@example.test');
    get('/test')->assertRedirect(route('verification.notice'));

    get($link)->assertRedirect('/test');

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    get('/test')->assertOk();
});

it('refuses a changed, expired or foreign link', function () {
    [$user, $link] = registerAndReadLink();

    get($link.'0')->assertForbidden();

    session()->flush();
    actingAs(member('Other', 'other@example.test'))->get($link)->assertForbidden();

    session()->flush();
    travel(61)->minutes();
    actingAs($user)->get($link)->assertForbidden();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('asks a guest to log in before verifying', function () {
    [, $link] = registerAndReadLink();
    auth()->logout();

    get($link)->assertRedirect(route('login'));
});

it('sends the link again, a few times a minute', function () {
    Notification::fake();
    actingAs($user = member('New', 'new@example.test', verified: false));

    foreach (range(1, 3) as $attempt) {
        post('/email/verification-notification')->assertSessionDoesntHaveErrors();
    }

    post('/email/verification-notification')->assertSessionHasErrors('throttle');
    Notification::assertSentToTimes($user, VerifyEmail::class, 3);
});

it('translates the verification page', function (string $locale) {
    actingAs(member('New', 'new@example.test', verified: false));
    app()->setLocale($locale);

    get('/email/verify')->assertOk()->assertDontSee('app::auth')->assertSee(__('app::auth.verify.title'));
})->with(['en', 'de', 'fr', 'lt', 'ru', 'tr']);

it('finds people by name, never by a part of their address', function () {
    actingAs(member('Me', 'me@example.test'));
    member('Peer Person', 'hidden.address@secret.test');

    foreach (['hidden', 'secret.test', '@', 'hidden.address@secret.tes'] as $needle) {
        Livewire::test(NewChat::class, ['panel' => 'test'])->set('search', $needle)->assertSet('users', []);
    }

    Livewire::test(NewChat::class, ['panel' => 'test'])->set('search', 'Peer')
        ->assertSee('Peer Person')
        ->assertDontSee('hidden.address@secret.test');
});

it('keeps the address of another person out of pages and payloads', function () {
    $me = member('Me', 'me@example.test');
    $peer = member('Peer Person', 'hidden.address@secret.test');
    $conversation = $me->createConversationWith($peer, 'Hello');
    actingAs($me);

    get("/test/{$conversation->id}")->assertOk()->assertDontSee($peer->email);
    Livewire::test(Info::class, ['conversation' => $conversation, 'panel' => 'test'])
        ->assertSee('Peer Person')
        ->assertDontSee($peer->email);

    expect($peer->fresh()->toJson())->not->toContain($peer->email)
        ->and((new Panel)->searchUsers('Peer')->toJson())->not->toContain($peer->email);
});
