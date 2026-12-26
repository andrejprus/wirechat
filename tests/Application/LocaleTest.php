<?php

use App\Models\User;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chats\Settings\Index as Settings;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withCookie;

function speaker(): User
{
    $user = User::create(['name' => 'Speaker', 'email' => 'speaker@example.test', 'password' => 'secret-password']);
    $user->forceFill(['email_verified_at' => now()])->save();

    return $user;
}

/** A request sets the locale of the application the tests share; the next one must do so itself. */
function forgetLocale(): void
{
    app()->setLocale('en');
}

it('offers the six languages and keeps APP_LOCALE without a choice', function () {
    $page = get('/login')->assertOk()->assertSee('<html lang="en">', false);

    foreach (['en', 'de', 'fr', 'tr', 'ru', 'lt'] as $locale) {
        $page->assertSee('dusk="locale-'.$locale.'"', false);
    }
});

it('keeps the chosen language in the session and a cookie', function () {
    from('/login')->post('/locale', ['locale' => 'ru'])
        ->assertRedirect('/login')
        ->assertSessionHas('locale', 'ru')
        ->assertCookie('locale', 'ru');
    forgetLocale();

    get('/login')->assertSee('<html lang="ru">', false)->assertSee(__('app::auth.login.title', locale: 'ru'));
});

it('reads the cookie once the session is gone', function () {
    withCookie('locale', 'lt')->get('/login')->assertSee('<html lang="lt">', false);
});

it('refuses a language that is not on the list', function (mixed $locale) {
    post('/locale', ['locale' => $locale])->assertSessionHasErrors('locale')->assertCookieMissing('locale');

    expect(session('locale'))->toBeNull();
})->with(['es', '../en', '', [['ru']]]);

it('ignores a stored language that is not on the list', function () {
    withCookie('locale', 'es')->get('/login')->assertSee('<html lang="en">', false);
});

it('keeps the language in Livewire update requests', function () {
    actingAs(speaker());
    post('/locale', ['locale' => 'ru']);
    forgetLocale();

    preg_match('/wire:snapshot="([^"]+)"/', get('/test')->assertOk()->getContent(), $snapshot);
    forgetLocale();

    $response = postJson(app('livewire')->getUpdateUri(), ['components' => [[
        'snapshot' => htmlspecialchars_decode($snapshot[1], ENT_QUOTES),
        'updates' => [],
        'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => []]],
    ]]], ['X-Livewire' => '1'])->assertOk();

    expect(app()->getLocale())->toBe('ru')
        ->and(json_decode($response->getContent(), true)['components'])->toHaveCount(1);
});

it('has the choice in the chat settings', function () {
    Livewire::actingAs(speaker())->test(Settings::class, ['panel' => 'test'])
        ->assertSee('dusk="locale-lt"', false)
        ->assertSee(route('locale.update'), false);
});

it('has the same application strings in every language', function () {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../../resources/app/lang/$locale/auth.php"));

    foreach (['de', 'fr', 'tr', 'ru', 'lt'] as $locale) {
        expect(array_diff($keys('en'), $keys($locale)))->toBe([], $locale);
    }
});
