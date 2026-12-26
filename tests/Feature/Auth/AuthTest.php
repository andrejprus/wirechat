<?php

use App\Models\User;
use App\Providers\AuthServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

// The pages belong to the application, not the package. The provider is registered
// here, so nothing leaks into other tests.
beforeEach(function () {
    config(['auth.providers.users.model' => User::class]);
    app()->register(AuthServiceProvider::class);
    Route::getRoutes()->refreshNameLookups();
});

function authUser(string $email = 'jane@example.test'): User
{
    $user = new User(['name' => 'Jane', 'email' => $email, 'password' => 'old-password']);
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

function newPassword(User $user, string $token, string $password = 'new-password'): array
{
    return [
        'token' => $token,
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
    ];
}

it('sends guests to the login page', function () {
    get('/test')->assertRedirect(route('login'));
    get('/')->assertRedirect('/test');
    get('/login')->assertOk()->assertSee('name="_token"', false);
    get('/register')->assertOk();
    get('/forgot-password')->assertOk();
});

it('has no passwordless sign-in', function () {
    authUser('jane@example.test');

    get('/_workbench')->assertNotFound();
    get('/_workbench/login/jane@example.test')->assertNotFound();
    get('/_workbench/user')->assertNotFound();
    assertGuest();
});

it('keeps a signed-in user on the home page as themselves', function () {
    $user = authUser();

    actingAs($user)->get('/')->assertRedirect('/test');
    assertAuthenticatedAs($user);
});

it('registers a user with a hashed password who still has to verify the address', function () {
    Notification::fake();

    post('/register', [
        'name' => 'Jane',
        'email' => ' Jane@Example.test ',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'jane@example.test')->firstOrFail();

    expect(Hash::check('secret-password', $user->password))->toBeTrue();
    assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    // Without the application's panel middleware the panel is simply closed.
    get('/test')->assertNotFound();
});

it('validates registration', function () {
    authUser();

    post('/register', [
        'name' => '',
        'email' => 'jane@example.test',
        'password' => 'short',
        'password_confirmation' => 'other',
    ])->assertSessionHasErrors(['name', 'email', 'password']);

    assertGuest();
});

it('logs in with a new session id and goes where the guest wanted', function () {
    $user = authUser();

    get('/test')->assertRedirect(route('login'));
    $before = session()->getId();
    session()->put('wirechat_pending_invite_token', 'abc');

    post('/login', ['email' => 'JANE@example.test', 'password' => 'old-password'])->assertRedirect('/test');

    expect(session()->getId())->not->toBe($before)
        ->and(session('wirechat_pending_invite_token'))->toBe('abc');
    assertAuthenticatedAs($user);
});

it('refuses a wrong password without keeping it', function () {
    authUser();

    from('/login')->post('/login', ['email' => 'jane@example.test', 'password' => 'nope'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => __('app::auth.errors.failed')]);

    expect(session()->getOldInput('password'))->toBeNull();
    assertGuest();
});

it('limits login attempts', function () {
    authUser();

    foreach (range(1, 5) as $attempt) {
        post('/login', ['email' => 'jane@example.test', 'password' => 'nope']);
    }

    post('/login', ['email' => 'jane@example.test', 'password' => 'old-password'])->assertSessionHasErrors('throttle');
    assertGuest();
});

it('limits the other forms', function (string $url) {
    foreach (range(1, 5) as $attempt) {
        post($url, [])->assertSessionDoesntHaveErrors('throttle');
    }

    post($url, [])->assertSessionHasErrors('throttle');
})->with(['/register', '/forgot-password', '/reset-password']);

it('logs out and discards the session', function () {
    actingAs(authUser());
    session()->put('marker', 'value');

    post('/logout')->assertRedirect(route('login'));

    expect(session('marker'))->toBeNull();
    assertGuest();
});

it('offers log out in the settings drawer', function () {
    actingAs(authUser());

    Livewire\Livewire::test('wirechat.chats.settings', ['panel' => 'test'])
        ->assertSeeHtml('action="'.route('logout').'"');
});

it('answers a reset request alike for known and unknown addresses', function () {
    Notification::fake();
    $user = authUser();

    foreach ([$user->email, 'nobody@example.test', $user->email] as $email) {
        from('/forgot-password')->post('/forgot-password', ['email' => $email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', __('app::auth.forgot.sent'))
            ->assertSessionHasNoErrors();
    }

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('links to the configured address in the mail', function () {
    config(['app.url' => 'https://wirechat.test']);
    $user = authUser();

    $mail = (new ResetPassword('the-token'))->toMail($user);

    expect($mail->actionUrl)->toStartWith('https://wirechat.test/reset-password/the-token?email=');
});

it('resets the password once', function () {
    $user = authUser();
    $token = Password::createToken($user);
    $remember = $user->getRememberToken();

    get("/reset-password/{$token}?email={$user->email}")->assertOk()->assertSee($token);

    post('/reset-password', newPassword($user, $token))->assertRedirect(route('login'));
    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue()
        ->and($user->getRememberToken())->not->toBe($remember);

    post('/reset-password', newPassword($user, $token, 'third-password'))->assertSessionHasErrors('email');
    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

it('ends a signed-in session when the password changes', function () {
    $user = authUser();

    post('/login', ['email' => $user->email, 'password' => 'old-password']);
    get('/test')->assertOk();

    $user->forceFill(['password' => 'new-password'])->save();
    // A new request would not have the user cached on the guard.
    app('auth')->forgetGuards();

    get('/test')->assertRedirect(route('login'));
});

it('refuses an expired token', function () {
    $user = authUser();
    $token = Password::createToken($user);

    travel(61)->minutes();

    post('/reset-password', newPassword($user, $token))->assertSessionHasErrors('email');
    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

it('translates the pages', function (string $locale) {
    app()->setLocale($locale);

    foreach (['login', 'register', 'forgot-password'] as $page) {
        get("/{$page}")->assertOk()->assertDontSee('app::auth');
    }

    $keys = fn (string $of) => array_keys(Arr::dot(require __DIR__."/../../../resources/app/lang/{$of}/auth.php"));

    expect($keys($locale))->toBe($keys('en'));
})->with(['de', 'fr', 'lt', 'ru', 'tr']);
