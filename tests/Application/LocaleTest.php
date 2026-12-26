<?php

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Dom\HTMLDocument;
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

it('offers one dropdown with a flag and native name for every locale', function (string $page) {
    if ($page === '/email/verify') {
        actingAs(User::factory()->unverified()->create());
    }

    $html = get($page)->assertOk()->assertSee('<html lang="en">', false)->getContent();
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    $selects = $document->querySelectorAll('select[name="locale"]');
    expect($selects->length)->toBe(1)
        ->and($document->querySelectorAll('button[name="locale"]')->length)->toBe(0)
        ->and($selects[0]->querySelectorAll('option')->length)->toBe(26)
        ->and($selects[0]->querySelectorAll('option[selected]')->length)->toBe(1)
        ->and($selects[0]->querySelector('option[selected]')->getAttribute('value'))->toBe('en');

    foreach (SetLocale::LOCALES as $locale => $name) {
        $option = $selects[0]->querySelector('option[value="'.$locale.'"]');
        expect($option->getAttribute('lang'))->toBe($locale)
            ->and($option->getAttribute('dusk'))->toBe("locale-$locale")
            ->and($option->textContent)->toBe($name)
            ->toMatch('/^\\p{Regional_Indicator}{2} \\p{L}/u');
    }
})->with(['/login', '/register', '/forgot-password', '/reset-password/example', '/email/verify']);

it('accepts and selects each registered language', function (string $locale) {
    from('/login')->post('/locale', ['locale' => $locale])
        ->assertRedirect('/login')->assertSessionHas('locale', $locale)->assertCookie('locale', $locale);
    forgetLocale();
    $html = get('/login')->assertOk()->assertSee('<html lang="'.$locale.'">', false)
        ->assertSee(__('app::auth.login.title', locale: $locale))->getContent();
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    expect($document->querySelector('select[name="locale"] option[selected]')->getAttribute('value'))->toBe($locale);
})->with(array_keys(SetLocale::LOCALES));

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
})->with(['xx', '../en', '', [['ru']]]);

it('ignores a stored language that is not on the list', function () {
    withCookie('locale', 'xx')->get('/login')->assertSee('<html lang="en">', false);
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
        ->assertSee('select name="locale"', false)
        ->assertSee('🇪🇸 Español')
        ->assertSee('🇯🇵 日本語')
        ->assertDontSee('button name="locale"', false)
        ->assertSee(route('locale.update'), false);
});

it('has the same application strings in every language', function () {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require __DIR__."/../../lang/$locale/auth.php"));

    foreach (array_keys(SetLocale::LOCALES) as $locale) {
        expect(array_diff($keys('en'), $keys($locale)))->toBe([], $locale);
    }
});

it('includes localised mail footer strings and preserves their action placeholder', function () {
    $root = __DIR__.'/../../lang';
    $english = array_keys(json_decode(file_get_contents("$root/de.json"), true, flags: JSON_THROW_ON_ERROR));

    foreach (array_diff(array_keys(SetLocale::LOCALES), ['en']) as $locale) {
        $messages = json_decode(file_get_contents("$root/$locale.json"), true, flags: JSON_THROW_ON_ERROR);
        expect(array_keys($messages))->toEqualCanonicalizing($english);
        foreach ($english as $key) {
            expect($messages[$key])->toBeString()->not->toBeEmpty()
                ->and(substr_count($messages[$key], ':actionText'))->toBe(substr_count($key, ':actionText'));
        }
    }
});
